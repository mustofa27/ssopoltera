<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Department;
use App\Models\ProgramStudy;
use App\Models\Role;
use App\Models\SsoSession;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacAndAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_without_manage_roles_cannot_assign_super_admin_or_modify_super_admin(): void
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $superAdmin = User::factory()->create(['is_active' => true, 'password_changed_at' => now()]);
        $superAdmin->roles()->attach($superAdminRole->id);

        $admin = User::factory()->create(['is_active' => true, 'password_changed_at' => now()]);
        $admin->roles()->attach($adminRole->id);

        $department = Department::create(['code' => 'IT', 'name' => 'IT Dept', 'is_active' => true]);
        $programStudy = ProgramStudy::create([
            'department_id' => $department->id,
            'code' => 'TI',
            'name' => 'Informatics',
            'is_active' => true,
        ]);

        // Admin cannot create a user with super-admin role.
        $this->actingAs($admin)
            ->post('/users', [
                'name' => 'Escalated User',
                'email' => 'escalated@campus.test',
                'user_type' => 'student',
                'nrp' => '20260001',
                'primary_department_id' => $department->id,
                'primary_program_study_id' => $programStudy->id,
                'is_active' => '1',
                'roles' => [$superAdminRole->id],
            ])
            ->assertStatus(403);

        // Admin cannot edit or toggle a super-admin account.
        $this->actingAs($admin)
            ->get("/users/{$superAdmin->id}/edit")
            ->assertStatus(403);

        $this->actingAs($admin)
            ->patch("/users/{$superAdmin->id}/toggle")
            ->assertStatus(403);

        // Admin cannot deactivate themselves.
        $this->actingAs($admin)
            ->patch("/users/{$admin->id}/toggle")
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_role_controller_validates_permissions_and_protects_system_role_slugs(): void
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $superAdmin = User::factory()->create(['is_active' => true, 'password_changed_at' => now()]);
        $superAdmin->roles()->attach($superAdminRole->id);

        // Arbitrary unknown permission rejected.
        $this->actingAs($superAdmin)
            ->post('/roles', [
                'name' => 'Custom Bad Role',
                'permissions' => ['non_existent_permission'],
            ])
            ->assertSessionHasErrors('permissions.0');

        // System role slug cannot be renamed, and super-admin cannot drop core permissions.
        $this->actingAs($superAdmin)
            ->put("/roles/{$superAdminRole->id}", [
                'name' => 'Super Admin',
                'slug' => 'renamed-slug',
                'permissions' => ['view_profile'],
            ])
            ->assertSessionHasErrors('permissions');

        $this->actingAs($superAdmin)
            ->put("/roles/{$superAdminRole->id}", [
                'name' => 'Super Admin Updated',
                'slug' => 'renamed-slug',
                'permissions' => ['manage_users', 'manage_roles'],
            ])
            ->assertRedirect(route('roles.index'));

        $this->assertSame('super-admin', $superAdminRole->fresh()->slug);
    }

    public function test_session_index_combines_search_and_status_filters_correctly(): void
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $superAdmin = User::factory()->create([
            'name' => 'Alice Admin',
            'email' => 'alice@campus.test',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        $superAdmin->roles()->attach($superAdminRole->id);

        // Expired session matching search IP
        SsoSession::create([
            'user_id' => $superAdmin->id,
            'application_id' => null,
            'session_token' => Str::random(64),
            'expires_at' => now()->subHour(),
            'ip_address' => '10.10.10.50',
            'last_activity' => now()->subHour(),
        ]);

        // Active session matching search IP
        SsoSession::create([
            'user_id' => $superAdmin->id,
            'application_id' => null,
            'session_token' => Str::random(64),
            'expires_at' => now()->addHour(),
            'ip_address' => '10.10.10.51',
            'last_activity' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->get('/sessions?q=Alice&status=active');

        $response->assertOk()
            ->assertSee('10.10.10.51')
            ->assertDontSee('10.10.10.50');
    }

    public function test_application_view_displays_effective_users_filtered_by_allowed_user_types(): void
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $userRole = Role::where('slug', 'user')->firstOrFail();

        $superAdmin = User::factory()->create(['is_active' => true, 'password_changed_at' => now()]);
        $superAdmin->roles()->attach($superAdminRole->id);

        $employee = User::factory()->create([
            'name' => 'Lecturer One',
            'email' => 'lecturer@campus.test',
            'user_type' => 'employee',
            'employee_type' => 'lecturer',
        ]);
        $employee->roles()->attach($userRole->id);

        $student = User::factory()->create([
            'name' => 'Student One',
            'email' => 'student@campus.test',
            'user_type' => 'student',
        ]);
        $student->roles()->attach($userRole->id);

        $application = Application::create([
            'name' => 'Staff Portal',
            'slug' => 'staff-portal',
            'redirect_uri' => 'https://staff.campus.test/callback',
            'allowed_user_types' => ['employee'],
            'is_active' => true,
        ]);
        $application->roles()->attach($userRole->id);

        $response = $this->actingAs($superAdmin)
            ->get("/applications/{$application->id}");

        $response->assertOk()
            ->assertSee('Lecturer One')
            ->assertDontSee('Student One');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_all_portal_views_render_without_errors(): void
    {
        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $superAdmin = User::factory()->create([
            'name' => 'Portal Super Admin',
            'email' => 'super@campus.test',
            'is_active' => true,
            'password_changed_at' => now(),
        ]);
        $superAdmin->roles()->attach($superAdminRole->id);

        $this->get('/login')->assertOk()->assertSee('Continue with Microsoft 365');

        $routes = [
            '/admin',
            '/profile',
            '/users',
            '/departments',
            '/program-studies',
            '/support-units',
            '/direction-board',
            '/profile-sync',
            '/roles',
            '/applications',
            '/sessions',
            '/tokens',
            '/audit-logs',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($superAdmin)->get($uri)->assertOk();
        }
    }
}
