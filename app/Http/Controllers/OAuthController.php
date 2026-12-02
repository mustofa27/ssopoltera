<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\OAuthAuthorizationCode;
use App\Models\SsoSession;
use App\Models\User;
use App\Models\UserAffiliation;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OAuthController extends Controller
{
    public function authorize(Request $request): RedirectResponse|Response
    {
        $validated = $request->validate([
            'response_type' => ['required', 'in:code'],
            'client_id' => ['required', 'string', 'max:255'],
            'redirect_uri' => ['required', 'url', 'max:255'],
            'scope' => ['nullable', 'string'],
            'state' => ['nullable', 'string', 'max:255'],
            'code_challenge' => ['nullable', 'string', 'min:43', 'max:128'],
            'code_challenge_method' => ['nullable', 'in:S256,plain'],
        ]);

        $application = Application::query()
            ->where('client_id', $validated['client_id'])
            ->where('is_active', true)
            ->first();

        // RFC 6749 §4.1.2.1: never redirect to an unverified client or redirect_uri.
        if (! $application) {
            return response()->view('auth.oauth-error', [
                'error' => 'invalid_client',
                'errorDescription' => 'Client application not found or inactive.',
            ], 400);
        }

        if ($application->redirect_uri !== $validated['redirect_uri']) {
            AuditLogger::log(
                event: 'oauth.authorization',
                action: 'denied',
                request: $request,
                userId: $request->user()?->id,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: ['reason' => 'redirect_uri_mismatch']
            );

            return response()->view('auth.oauth-error', [
                'error' => 'invalid_request',
                'errorDescription' => 'The redirect URI does not match the registered client configuration.',
            ], 400);
        }

        $verifiedRedirectUri = $application->redirect_uri;
        $state = $validated['state'] ?? null;
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active) {
            return $this->authorizationError($verifiedRedirectUri, 'access_denied', 'Authentication required.', $state);
        }

        if (! $application->allowsUserType($user->user_type)) {
            AuditLogger::log(
                event: 'oauth.authorization',
                action: 'denied',
                request: $request,
                userId: $user->id,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: [
                    'reason' => 'user_type_not_allowed',
                    'user_type' => $user->user_type,
                    'allowed_user_types' => $application->allowed_user_types,
                ]
            );

            return $this->authorizationError($verifiedRedirectUri, 'access_denied', 'User type is not allowed for this application.', $state);
        }

        if (! $user->hasAccessToApplication($application->id)) {
            AuditLogger::log(
                event: 'oauth.authorization',
                action: 'denied',
                request: $request,
                userId: $user->id,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: ['reason' => 'application_access_denied']
            );

            return $this->authorizationError($verifiedRedirectUri, 'access_denied', 'User has no access to this application for the current role or user type.', $state);
        }

        $requestedScopes = collect(explode(' ', trim((string) ($validated['scope'] ?? ''))))
            ->map(fn (string $scope) => trim($scope))
            ->filter()
            ->unique()
            ->values();

        $allowedScopes = collect($application->allowed_scopes ?? []);

        if ($requestedScopes->isNotEmpty() && $allowedScopes->isNotEmpty()) {
            $invalidScopes = $requestedScopes->diff($allowedScopes);

            if ($invalidScopes->isNotEmpty()) {
                return $this->authorizationError($verifiedRedirectUri, 'invalid_scope', 'One or more scopes are not allowed.', $state);
            }
        }

        $plainCode = Str::random(96);
        $codeChallenge = $validated['code_challenge'] ?? null;
        $codeChallengeMethod = $codeChallenge ? ($validated['code_challenge_method'] ?? 'S256') : null;

        $authorizationCode = OAuthAuthorizationCode::create([
            'user_id' => $user->id,
            'application_id' => $application->id,
            'code' => OAuthAuthorizationCode::hashCode($plainCode),
            'scopes' => $requestedScopes->all(),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => $codeChallengeMethod,
            'expires_at' => now()->addMinutes((int) config('security.sso.authorization_code_ttl_minutes', 5)),
        ]);

        AuditLogger::log(
            event: 'oauth.authorization',
            action: 'issued',
            request: $request,
            userId: $user->id,
            targetType: Application::class,
            targetId: $application->id,
            targetLabel: $application->slug,
            metadata: [
                'scopes' => $authorizationCode->scopes,
                'pkce' => $codeChallenge !== null,
            ]
        );

        $redirectParams = [
            'code' => $plainCode,
        ];

        if (! empty($state)) {
            $redirectParams['state'] = $state;
        }

        return redirect()->away($this->appendQueryParams($verifiedRedirectUri, $redirectParams));
    }

    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grant_type' => ['required', 'in:authorization_code,refresh_token'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => ['required', 'string', 'max:255'],
        ]);

        if ($validated['grant_type'] === 'authorization_code') {
            $payload = $request->validate([
                'code' => ['required', 'string'],
                'redirect_uri' => ['required', 'url', 'max:255'],
                'code_verifier' => ['nullable', 'string', 'min:43', 'max:128'],
            ]);
        } else {
            $payload = $request->validate([
                'refresh_token' => ['required', 'string'],
            ]);
        }

        $application = Application::query()
            ->where('client_id', $validated['client_id'])
            ->where('is_active', true)
            ->first();

        if (! $application || ! hash_equals($application->client_secret, $validated['client_secret'])) {
            return $this->noStoreJson(['error' => 'invalid_client'], 401);
        }

        if ($validated['grant_type'] === 'authorization_code') {
            return $this->issueTokenFromAuthorizationCode($request, $application, $payload);
        }

        return $this->issueTokenFromRefreshToken($request, $application, $payload);
    }

    /**
     * @param  array{code:string,redirect_uri:string,code_verifier?:string|null}  $payload
     */
    private function issueTokenFromAuthorizationCode(Request $request, Application $application, array $payload): JsonResponse
    {
        if ($application->redirect_uri !== $payload['redirect_uri']) {
            return $this->noStoreJson(['error' => 'invalid_grant', 'error_description' => 'Redirect URI mismatch.'], 400);
        }

        $hashedCode = OAuthAuthorizationCode::hashCode($payload['code']);

        $authorizationCode = OAuthAuthorizationCode::query()
            ->where('code', $hashedCode)
            ->where('application_id', $application->id)
            ->whereNull('used_at')
            ->first();

        if (! $authorizationCode || $authorizationCode->expires_at->isPast()) {
            return $this->noStoreJson(['error' => 'invalid_grant'], 400);
        }

        if ($authorizationCode->code_challenge !== null) {
            $verifier = (string) ($payload['code_verifier'] ?? '');

            if (! $this->verifyPkceChallenge($verifier, $authorizationCode->code_challenge, $authorizationCode->code_challenge_method ?? 'S256')) {
                return $this->noStoreJson([
                    'error' => 'invalid_grant',
                    'error_description' => 'PKCE verification failed.',
                ], 400);
            }
        }

        $authorizedUser = User::query()->find($authorizationCode->user_id);

        if (! $authorizedUser || ! $authorizedUser->is_active || ! $application->isAccessibleToUser($authorizedUser)) {
            $reason = ! $authorizedUser || ! $authorizedUser->is_active
                ? 'account_inactive'
                : (! $application->allowsUserType($authorizedUser->user_type) ? 'user_type_not_allowed' : 'application_access_denied');

            AuditLogger::log(
                event: 'oauth.token',
                action: 'denied',
                request: $request,
                userId: $authorizationCode->user_id,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: [
                    'reason' => $reason,
                    'user_type' => $authorizedUser?->user_type,
                    'allowed_user_types' => $application->allowed_user_types,
                ]
            );

            return $this->noStoreJson([
                'error' => 'access_denied',
                'error_description' => 'User does not have active access to this application.',
            ], 403);
        }

        $accessToken = Str::random(80);
        $refreshToken = Str::random(80);
        $accessTokenTtlMinutes = (int) config('security.sso.access_token_ttl_minutes', 60);

        $session = DB::transaction(function () use ($request, $application, $authorizationCode, $accessToken, $refreshToken, $accessTokenTtlMinutes): ?SsoSession {
            $consumed = OAuthAuthorizationCode::query()
                ->whereKey($authorizationCode->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            if ($consumed !== 1) {
                return null;
            }

            return SsoSession::create([
                'user_id' => $authorizationCode->user_id,
                'application_id' => $application->id,
                'session_token' => Str::random(64),
                'access_token_hash' => SsoSession::hashToken($accessToken),
                'refresh_token_hash' => SsoSession::hashToken($refreshToken),
                'token_preview' => SsoSession::makePreview($accessToken),
                'scopes' => $authorizationCode->scopes ?? [],
                'expires_at' => now()->addMinutes($accessTokenTtlMinutes),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity' => now(),
            ]);
        });

        if (! $session) {
            return $this->noStoreJson(['error' => 'invalid_grant'], 400);
        }

        AuditLogger::log(
            event: 'oauth.token',
            action: 'issued',
            request: $request,
            userId: $authorizationCode->user_id,
            targetType: Application::class,
            targetId: $application->id,
            targetLabel: $application->slug,
            metadata: ['session_id' => $session->id]
        );

        return $this->noStoreJson([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTokenTtlMinutes * 60,
            'refresh_token' => $refreshToken,
            'scope' => implode(' ', $authorizationCode->scopes ?? []),
        ]);
    }

    /**
     * @param  array{refresh_token:string}  $payload
     */
    private function issueTokenFromRefreshToken(Request $request, Application $application, array $payload): JsonResponse
    {
        $refreshHash = SsoSession::hashToken($payload['refresh_token']);

        $session = SsoSession::query()
            ->where('application_id', $application->id)
            ->where('refresh_token_hash', $refreshHash)
            ->first();

        if (! $session) {
            return $this->noStoreJson(['error' => 'invalid_grant'], 400);
        }

        $refreshTokenTtlMinutes = (int) config('security.sso.refresh_token_ttl_minutes', 43200);

        if ($refreshTokenTtlMinutes > 0 && $session->created_at && $session->created_at->copy()->addMinutes($refreshTokenTtlMinutes)->isPast()) {
            return $this->noStoreJson(['error' => 'invalid_grant', 'error_description' => 'Refresh token expired.'], 400);
        }

        $authorizedUser = User::query()->find($session->user_id);

        if (! $authorizedUser || ! $authorizedUser->is_active || ! $application->isAccessibleToUser($authorizedUser)) {
            $reason = ! $authorizedUser || ! $authorizedUser->is_active
                ? 'account_inactive'
                : (! $application->allowsUserType($authorizedUser->user_type) ? 'user_type_not_allowed' : 'application_access_denied');

            AuditLogger::log(
                event: 'oauth.token',
                action: 'denied',
                request: $request,
                userId: $session->user_id,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: [
                    'reason' => $reason,
                    'user_type' => $authorizedUser?->user_type,
                    'allowed_user_types' => $application->allowed_user_types,
                    'grant_type' => 'refresh_token',
                ]
            );

            return $this->noStoreJson([
                'error' => 'access_denied',
                'error_description' => 'User does not have active access to this application.',
            ], 403);
        }

        $accessTokenTtlMinutes = (int) config('security.sso.access_token_ttl_minutes', 60);
        $newAccessToken = Str::random(80);
        $newRefreshToken = Str::random(80);

        $session->update([
            'access_token_hash' => SsoSession::hashToken($newAccessToken),
            'refresh_token_hash' => SsoSession::hashToken($newRefreshToken),
            'token_preview' => SsoSession::makePreview($newAccessToken),
            'expires_at' => now()->addMinutes($accessTokenTtlMinutes),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'last_activity' => now(),
        ]);

        AuditLogger::log(
            event: 'oauth.token',
            action: 'refreshed',
            request: $request,
            userId: $session->user_id,
            targetType: Application::class,
            targetId: $application->id,
            targetLabel: $application->slug,
            metadata: ['session_id' => $session->id]
        );

        return $this->noStoreJson([
            'access_token' => $newAccessToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTokenTtlMinutes * 60,
            'refresh_token' => $newRefreshToken,
            'scope' => implode(' ', $session->scopes ?? []),
        ]);
    }

    public function userinfo(Request $request): JsonResponse
    {
        $bearerToken = $request->bearerToken();

        if (! $bearerToken) {
            return $this->noStoreJson(['error' => 'invalid_token'], 401);
        }

        $session = SsoSession::query()
            ->with(['application', 'user.affiliations.department', 'user.affiliations.programStudy', 'user.affiliations.supportUnit'])
            ->where('access_token_hash', SsoSession::hashToken($bearerToken))
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return $this->noStoreJson(['error' => 'invalid_token'], 401);
        }

        $user = $session->user;

        if (! $user || ! $user->is_active) {
            return $this->noStoreJson(['error' => 'invalid_token'], 401);
        }

        if ($session->application && ! $session->application->isAccessibleToUser($user)) {
            return $this->noStoreJson(['error' => 'invalid_token'], 401);
        }

        $roles = $user->roles()
            ->select(['roles.name', 'roles.slug'])
            ->whereHas('applications', function ($query) use ($session) {
                $query->where('applications.id', $session->application_id);
            })
            ->orderBy('roles.name')
            ->get()
            ->map(fn ($role) => [
                'name' => $role->name,
                'slug' => $role->slug,
            ])
            ->values();

        $session->update(['last_activity' => now()]);

        $primaryAffiliation = $user->affiliations->firstWhere('is_primary', true);

        return $this->noStoreJson([
            'sub' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'department' => $user->department,
            'job_title' => $user->job_title,
            'user_type' => $user->user_type,
            'employee_type' => $user->employee_type,
            'nip' => $user->nip,
            'nrp' => $user->nrp,
            'roles' => $roles,
            'organization' => [
                'department' => optional(optional($primaryAffiliation)->department)->name,
                'program_study' => optional(optional($primaryAffiliation)->programStudy)->name,
                'support_unit' => optional(optional($primaryAffiliation)->supportUnit)->name,
            ],
            'affiliations' => $user->affiliations->map(fn (UserAffiliation $affiliation): array => $affiliation->toApiArray())->values(),
        ]);
    }

    private function verifyPkceChallenge(string $verifier, string $challenge, string $method): bool
    {
        if ($verifier === '') {
            return false;
        }

        if ($method === 'plain') {
            return hash_equals($challenge, $verifier);
        }

        $computed = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return hash_equals($challenge, $computed);
    }

    /**
     * @param  array<string, string>  $params
     */
    private function appendQueryParams(string $uri, array $params): string
    {
        $separator = str_contains($uri, '?') ? '&' : '?';

        return $uri.$separator.http_build_query($params);
    }

    private function authorizationError(string $redirectUri, string $error, string $description, ?string $state = null): RedirectResponse
    {
        $params = [
            'error' => $error,
            'error_description' => $description,
        ];

        if ($state) {
            $params['state'] = $state;
        }

        return redirect()->away($this->appendQueryParams($redirectUri, $params));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function noStoreJson(array $data, int $status = 200): JsonResponse
    {
        return response()
            ->json($data, $status)
            ->header('Cache-Control', 'no-store')
            ->header('Pragma', 'no-cache');
    }
}
