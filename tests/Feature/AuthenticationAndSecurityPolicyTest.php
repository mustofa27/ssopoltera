<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthenticationAndSecurityPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_microsoft_callback_does_not_reactivate_deactivated_user(): void
    {
        $deactivatedUser = User::factory()->create([
            'microsoft_id' => 'ms-object-123',
            'email' => 'deactivated@campus.test',
            'is_active' => false,
        ]);

        $socialiteUser = new SocialiteUser;
        $socialiteUser->id = 'ms-object-123';
        $socialiteUser->name = 'Deactivated User';
        $socialiteUser->email = 'deactivated@campus.test';
        $socialiteUser->user = ['department' => 'IT', 'jobTitle' => 'Lecturer'];

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('microsoft')->once()->andReturn($provider);

        $this->get('/auth/microsoft/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertFalse($deactivatedUser->fresh()->is_active);
    }

    public function test_ip_policy_fails_closed_when_allowlist_enforced_but_empty(): void
    {
        config([
            'security.ip_filter.enabled' => true,
            'security.ip_filter.enforce_allowlist' => true,
            'security.ip_filter.allowlist' => [],
            'security.ip_filter.denylist' => [],
        ]);

        $this->get('/login')->assertStatus(403);
    }

    public function test_expired_local_password_redirects_to_profile_for_self_service_change(): void
    {
        config(['security.password_policy.expiration_days' => 90]);

        $user = User::factory()->create([
            'password' => 'OldPassword!123',
            'password_changed_at' => now()->subDays(120),
            'microsoft_id' => null,
            'is_active' => true,
        ]);

        // Visiting dashboard redirects to profile.edit instead of logging out.
        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        // User can still access /profile and change password.
        $this->actingAs($user)
            ->get('/profile')
            ->assertOk();

        // Reusing current password is blocked.
        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'OldPassword!123',
                'password' => 'OldPassword!123',
                'password_confirmation' => 'OldPassword!123',
            ])
            ->assertSessionHasErrors('password');

        // Setting a compliant new password succeeds and unlocks dashboard.
        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'OldPassword!123',
                'password' => 'NewSecurePass!456',
                'password_confirmation' => 'NewSecurePass!456',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->actingAs($user->fresh())
            ->get('/admin')
            ->assertOk();
    }

    public function test_account_lockout_triggers_after_configured_failed_attempts(): void
    {
        config([
            'security.account_lockout.max_attempts' => 2,
            'security.account_lockout.lockout_minutes' => 15,
        ]);

        $user = User::factory()->create([
            'email' => 'locked@campus.test',
            'password' => 'ValidPass!1234',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-1',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-2',
        ])->assertSessionHasErrors('email');

        $this->assertNotNull($user->fresh()->locked_until);
        $this->assertTrue($user->fresh()->locked_until->isFuture());
    }
}
