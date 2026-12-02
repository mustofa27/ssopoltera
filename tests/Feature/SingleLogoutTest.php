<?php

namespace Tests\Feature;

use App\Jobs\NotifyApplicationLogoutJob;
use App\Models\Application;
use App\Models\SsoSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class SingleLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_logout_revokes_sso_and_web_sessions_and_queues_app_notifications(): void
    {
        Queue::fake();
        config(['session.driver' => 'database']);

        $user = User::factory()->create([
            'is_active' => true,
            'password_changed_at' => now(),
        ]);

        $app = Application::create([
            'name' => 'Portal Client',
            'slug' => 'portal-client',
            'client_id' => 'slo-client-id',
            'client_secret' => 'slo-client-secret',
            'redirect_uri' => 'https://client.example.test/callback',
            'logout_uri' => 'https://client.example.test/logout-webhook',
            'is_active' => true,
        ]);

        SsoSession::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'session_token' => Str::random(64),
            'access_token_hash' => SsoSession::hashToken('token-1'),
            'expires_at' => now()->addHour(),
            'last_activity' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'web-session-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('payload'),
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('sso_sessions', 0);
        $this->assertDatabaseMissing('sessions', ['id' => 'web-session-123']);

        Queue::assertPushed(NotifyApplicationLogoutJob::class, function (NotifyApplicationLogoutJob $job) use ($app, $user): bool {
            return $job->applicationId === $app->id
                && $job->userId === $user->id
                && $job->method === 'password';
        });
    }

    public function test_notify_application_logout_job_sends_valid_hmac_signature(): void
    {
        Http::fake([
            'https://client.example.test/logout-webhook' => Http::response(['ok' => true], 200),
        ]);

        $user = User::factory()->create();
        $app = Application::create([
            'name' => 'Webhook App',
            'slug' => 'webhook-app',
            'client_id' => 'webhook-client',
            'client_secret' => 'webhook-secret',
            'redirect_uri' => 'https://client.example.test/callback',
            'logout_uri' => 'https://client.example.test/logout-webhook',
            'is_active' => true,
        ]);

        $job = new NotifyApplicationLogoutJob(
            applicationId: $app->id,
            userId: $user->id,
            userEmail: $user->email,
            method: 'password',
            occurredAt: now()->toIso8601String(),
        );

        $job->handle();

        Http::assertSent(function ($request) use ($app): bool {
            $expectedSig = hash_hmac('sha256', $request->body(), $app->client_secret);

            return $request->url() === $app->logout_uri
                && $request->hasHeader('X-SSO-Event', 'single_logout')
                && $request->hasHeader('X-SSO-Signature', $expectedSig);
        });
    }

    public function test_backchannel_logout_validates_signature_and_blocks_replays(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $sourceApp = Application::create([
            'name' => 'Source App',
            'slug' => 'source-app',
            'client_id' => 'source-client-id',
            'client_secret' => 'source-client-secret',
            'redirect_uri' => 'https://source.example.test/cb',
            'logout_uri' => 'https://source.example.test/slo',
            'is_active' => true,
        ]);

        $otherApp = Application::create([
            'name' => 'Other App',
            'slug' => 'other-app',
            'client_id' => 'other-client-id',
            'client_secret' => 'other-client-secret',
            'redirect_uri' => 'https://other.example.test/cb',
            'logout_uri' => 'https://other.example.test/slo',
            'is_active' => true,
        ]);

        SsoSession::create([
            'user_id' => $user->id,
            'application_id' => $otherApp->id,
            'session_token' => Str::random(64),
            'expires_at' => now()->addHour(),
            'last_activity' => now(),
        ]);

        $payload = json_encode([
            'client_id' => $sourceApp->client_id,
            'user_email' => $user->email,
            'timestamp' => now()->timestamp,
        ]);
        $signature = hash_hmac('sha256', (string) $payload, $sourceApp->client_secret);

        // Invalid signature rejected.
        $this->call(
            'POST',
            '/sso/backchannel/logout',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_SIGNATURE' => 'invalid-signature',
            ],
            (string) $payload
        )->assertStatus(401);

        // First valid signed request succeeds.
        $this->call(
            'POST',
            '/sso/backchannel/logout',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_SIGNATURE' => $signature,
            ],
            (string) $payload
        )->assertOk()
            ->assertJsonPath('data.revoked_sessions', 1)
            ->assertJsonPath('data.queued_notifications', 1);

        // Replaying the exact same request within timestamp window is rejected with 409.
        $this->call(
            'POST',
            '/sso/backchannel/logout',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SSO_SIGNATURE' => $signature,
            ],
            (string) $payload
        )->assertStatus(409);
    }
}
