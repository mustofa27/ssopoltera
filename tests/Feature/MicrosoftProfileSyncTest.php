<?php

namespace Tests\Feature;

use App\Jobs\ImportMicrosoftUsersJob;
use App\Jobs\SyncMicrosoftUsersJob;
use App\Models\Department;
use App\Models\ProgramStudy;
use App\Models\Role;
use App\Models\User;
use App\Models\UserAffiliation;
use App\Support\MicrosoftProfileSyncService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MicrosoftProfileSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Cache::flush();

        config([
            'services.microsoft.tenant' => 'tenant-123',
            'services.microsoft.client_id' => 'ms-client-id',
            'services.microsoft.client_secret' => 'ms-client-secret',
            'security.profile_sync.enabled' => true,
            'security.profile_sync.import_enabled' => true,
        ]);
    }

    public function test_sync_all_reuses_cached_graph_token_and_preserves_program_study_department_consistency(): void
    {
        $deptA = Department::create(['code' => 'DEPT-A', 'name' => 'Department A', 'is_active' => true]);
        $deptB = Department::create(['code' => 'DEPT-B', 'name' => 'Department B', 'is_active' => true]);
        $programStudyA = ProgramStudy::create([
            'department_id' => $deptA->id,
            'code' => 'PS-A',
            'name' => 'Program A',
            'is_active' => true,
        ]);

        $user1 = User::factory()->create([
            'microsoft_id' => 'ms-1',
            'email' => 'one@campus.test',
            'user_type' => 'employee',
            'employee_type' => 'lecturer',
        ]);
        UserAffiliation::create([
            'user_id' => $user1->id,
            'department_id' => $deptA->id,
            'program_study_id' => $programStudyA->id,
            'affiliation_type' => 'lecturer',
            'is_primary' => true,
        ]);

        $user2 = User::factory()->create([
            'microsoft_id' => 'ms-2',
            'email' => 'two@campus.test',
            'user_type' => 'employee',
            'employee_type' => 'staff',
        ]);

        Http::fake([
            'https://login.microsoftonline.com/tenant-123/oauth2/v2.0/token' => Http::response([
                'access_token' => 'cached-graph-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/ms-1*' => Http::response([
                'id' => 'ms-1',
                'displayName' => 'Lecturer One Updated',
                'mail' => 'one@campus.test',
                'department' => 'Department B',
                'jobTitle' => 'Senior Lecturer',
            ], 200),
            'https://graph.microsoft.com/v1.0/users/ms-2*' => Http::response([
                'id' => 'ms-2',
                'displayName' => 'Staff Two Updated',
                'mail' => 'two@campus.test',
                'department' => 'Department B',
                'jobTitle' => 'Admin Staff',
            ], 200),
        ]);

        $summary = app(MicrosoftProfileSyncService::class)->syncAllMicrosoftUsers();

        $this->assertSame(['total' => 2, 'success' => 2, 'failed' => 0], $summary);

        // Graph token endpoint called ONLY once for 2 users.
        Http::assertSentCount(3);

        // User 1 primary affiliation kept Department A because it is tied to Program A.
        $this->assertSame($deptA->id, $user1->fresh()->primaryAffiliation->department_id);
        // User 2 had no primary affiliation and received Department B.
        $this->assertSame($deptB->id, $user2->fresh()->primaryAffiliation->department_id);
    }

    public function test_profile_sync_controller_dispatches_queued_jobs(): void
    {
        Queue::fake();

        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $admin = User::factory()->create(['is_active' => true, 'password_changed_at' => now()]);
        $admin->roles()->attach($superAdminRole->id);

        $this->actingAs($admin)
            ->post('/profile-sync/import-all')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post('/profile-sync/sync-all')
            ->assertRedirect()
            ->assertSessionHas('success');

        Queue::assertPushed(ImportMicrosoftUsersJob::class);
        Queue::assertPushed(SyncMicrosoftUsersJob::class);
    }
}
