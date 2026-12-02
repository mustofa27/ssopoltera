<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\OAuthAuthorizationCode;
use App\Models\Role;
use App\Models\SsoSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithApplication(array $appOverrides = [], array $userOverrides = []): array
    {
        $role = Role::create([
            'name' => 'Staff Role',
            'slug' => 'staff-role',
            'permissions' => ['view_profile'],
            'is_system' => false,
        ]);

        $user = User::factory()->create(array_merge([
            'user_type' => 'employee',
            'employee_type' => 'lecturer',
            'is_active' => true,
            'password_changed_at' => now(),
        ], $userOverrides));
        $user->roles()->attach($role->id);

        $application = Application::create(array_merge([
            'name' => 'Campus App',
            'slug' => 'campus-app',
            'client_id' => 'client-uuid-123',
            'client_secret' => 'client-secret-xyz',
            'redirect_uri' => 'https://app.example.test/callback',
            'allowed_scopes' => ['openid', 'profile', 'email'],
            'allowed_user_types' => ['employee'],
            'is_active' => true,
        ], $appOverrides));
        $application->roles()->attach($role->id);

        return [$user, $application, $role];
    }

    public function test_authorize_does_not_open_redirect_on_invalid_client_or_redirect_uri(): void
    {
        [$user, $application] = $this->createUserWithApplication();

        $this->actingAs($user)
            ->get('/oauth/authorize?'.http_build_query([
                'response_type' => 'code',
                'client_id' => 'unknown-client',
                'redirect_uri' => 'https://evil.example/phish',
            ]))
            ->assertStatus(400)
            ->assertSee('invalid_client');

        $this->actingAs($user)
            ->get('/oauth/authorize?'.http_build_query([
                'response_type' => 'code',
                'client_id' => $application->client_id,
                'redirect_uri' => 'https://evil.example/phish',
            ]))
            ->assertStatus(400)
            ->assertSee('invalid_request');
    }

    public function test_full_oauth_flow_with_pkce_hashed_tokens_scope_preservation_and_replay_rejection(): void
    {
        [$user, $application] = $this->createUserWithApplication([
            'redirect_uri' => 'https://app.example.test/callback?source=sso',
        ]);

        $verifier = str_repeat('a', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $authorizeResponse = $this->actingAs($user)
            ->get('/oauth/authorize?'.http_build_query([
                'response_type' => 'code',
                'client_id' => $application->client_id,
                'redirect_uri' => $application->redirect_uri,
                'scope' => 'openid profile',
                'state' => 'state-123',
                'code_challenge' => $challenge,
                'code_challenge_method' => 'S256',
            ]));

        $authorizeResponse->assertRedirect();
        $location = (string) $authorizeResponse->headers->get('Location');
        $this->assertStringStartsWith('https://app.example.test/callback?source=sso&', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $queryParams);
        $this->assertSame('state-123', $queryParams['state'] ?? null);
        $plainCode = (string) ($queryParams['code'] ?? '');
        $this->assertNotEmpty($plainCode);

        // Authorization code is stored hashed, not plaintext.
        $storedCode = OAuthAuthorizationCode::firstOrFail();
        $this->assertNotSame($plainCode, $storedCode->code);
        $this->assertSame(OAuthAuthorizationCode::hashCode($plainCode), $storedCode->code);

        // Wrong PKCE verifier is rejected.
        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $application->client_id,
            'client_secret' => $application->client_secret,
            'code' => $plainCode,
            'redirect_uri' => $application->redirect_uri,
            'code_verifier' => str_repeat('b', 64),
        ])->assertStatus(400)
            ->assertJsonPath('error', 'invalid_grant');

        // Valid PKCE verifier exchanges for access & refresh tokens with no-store headers.
        $tokenResponse = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $application->client_id,
            'client_secret' => $application->client_secret,
            'code' => $plainCode,
            'redirect_uri' => $application->redirect_uri,
            'code_verifier' => $verifier,
        ]);

        $tokenResponse->assertOk()
            ->assertHeader('Pragma', 'no-cache')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('scope', 'openid profile');
        $this->assertStringContainsString('no-store', (string) $tokenResponse->headers->get('Cache-Control'));

        $accessToken = (string) $tokenResponse->json('access_token');
        $refreshToken = (string) $tokenResponse->json('refresh_token');

        // Replaying the same authorization code fails.
        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $application->client_id,
            'client_secret' => $application->client_secret,
            'code' => $plainCode,
            'redirect_uri' => $application->redirect_uri,
            'code_verifier' => $verifier,
        ])->assertStatus(400)
            ->assertJsonPath('error', 'invalid_grant');

        // Stored session uses SHA-256 token hashes.
        $session = SsoSession::firstOrFail();
        $this->assertSame(SsoSession::hashToken($accessToken), $session->access_token_hash);
        $this->assertSame(SsoSession::hashToken($refreshToken), $session->refresh_token_hash);
        $this->assertSame(['openid', 'profile'], $session->scopes);

        // Userinfo succeeds with Bearer token.
        $this->withToken($accessToken)
            ->getJson('/oauth/userinfo')
            ->assertOk()
            ->assertJsonPath('sub', (string) $user->id)
            ->assertJsonPath('email', $user->email);

        // Refresh rotates tokens and preserves granted scopes.
        $refreshResponse = $this->postJson('/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $application->client_id,
            'client_secret' => $application->client_secret,
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertOk()
            ->assertJsonPath('scope', 'openid profile');

        $newAccessToken = (string) $refreshResponse->json('access_token');
        $newRefreshToken = (string) $refreshResponse->json('refresh_token');
        $this->assertNotSame($accessToken, $newAccessToken);
        $this->assertNotSame($refreshToken, $newRefreshToken);

        // Old access token no longer works.
        $this->withToken($accessToken)
            ->getJson('/oauth/userinfo')
            ->assertStatus(401);

        // Deactivating the user blocks both userinfo and refresh_token immediately.
        $user->update(['is_active' => false]);

        $this->withToken($newAccessToken)
            ->getJson('/oauth/userinfo')
            ->assertStatus(401);

        $this->postJson('/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $application->client_id,
            'client_secret' => $application->client_secret,
            'refresh_token' => $newRefreshToken,
        ])->assertStatus(403)
            ->assertJsonPath('error', 'access_denied');
    }
}
