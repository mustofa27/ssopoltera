<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\OAuthAuthorizationCode;
use App\Models\SsoSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PruneExpiredSsoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_prune_expired_command_deletes_stale_records_and_preserves_active_ones(): void
    {
        config(['security.sso.refresh_token_ttl_minutes' => 60]);

        $user = User::factory()->create();
        $app = Application::create([
            'name' => 'Prune App',
            'slug' => 'prune-app',
            'redirect_uri' => 'https://prune.example.test/cb',
            'is_active' => true,
        ]);

        // Expired auth code (should be pruned)
        OAuthAuthorizationCode::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'code' => OAuthAuthorizationCode::hashCode('expired-code'),
            'expires_at' => now()->subMinute(),
        ]);

        // Used auth code (should be pruned)
        OAuthAuthorizationCode::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'code' => OAuthAuthorizationCode::hashCode('used-code'),
            'expires_at' => now()->addMinutes(5),
            'used_at' => now(),
        ]);

        // Active unused auth code (should remain)
        $activeCode = OAuthAuthorizationCode::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'code' => OAuthAuthorizationCode::hashCode('active-code'),
            'expires_at' => now()->addMinutes(5),
        ]);

        // Stale expired session past refresh TTL (should be pruned)
        $staleSession = SsoSession::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'session_token' => Str::random(64),
            'access_token_hash' => SsoSession::hashToken('stale-access'),
            'refresh_token_hash' => SsoSession::hashToken('stale-refresh'),
            'expires_at' => now()->subMinutes(10),
            'last_activity' => now()->subHours(2),
        ]);
        SsoSession::whereKey($staleSession->id)->update(['created_at' => now()->subHours(2)]);

        // Active session (should remain)
        $activeSession = SsoSession::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'session_token' => Str::random(64),
            'access_token_hash' => SsoSession::hashToken('active-access'),
            'refresh_token_hash' => SsoSession::hashToken('active-refresh'),
            'expires_at' => now()->addHour(),
            'last_activity' => now(),
        ]);

        $this->artisan('sso:prune-expired')
            ->assertExitCode(0);

        $this->assertDatabaseCount('oauth_authorization_codes', 1);
        $this->assertDatabaseHas('oauth_authorization_codes', ['id' => $activeCode->id]);

        $this->assertDatabaseCount('sso_sessions', 1);
        $this->assertDatabaseHas('sso_sessions', ['id' => $activeSession->id]);
    }
}
