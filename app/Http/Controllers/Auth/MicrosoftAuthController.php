<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\SsoSession;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class MicrosoftAuthController extends Controller
{
    /**
     * Redirect to Microsoft authentication page.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('microsoft')
            ->scopes(['openid', 'profile', 'email', 'User.Read'])
            ->redirect();
    }

    /**
     * Handle Microsoft callback.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            $microsoftUser = Socialite::driver('microsoft')->user();
            $microsoftId = trim((string) $microsoftUser->getId());
            $incomingEmail = trim((string) $microsoftUser->getEmail());

            if ($microsoftId === '' || $incomingEmail === '') {
                AuditLogger::log(
                    event: 'auth.login',
                    action: 'failed',
                    request: $request,
                    targetType: User::class,
                    metadata: ['method' => 'microsoft_oauth', 'reason' => 'missing_identity_claims']
                );

                return redirect()->route('login')->with('error', 'Unable to verify your Microsoft account identity.');
            }

            $user = User::query()
                ->where('microsoft_id', $microsoftId)
                ->first();

            if (! $user) {
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [strtolower($incomingEmail)])
                    ->first();
            }

            if ($user) {
                if (! $user->is_active) {
                    AuditLogger::log(
                        event: 'auth.login',
                        action: 'failed',
                        request: $request,
                        userId: $user->id,
                        targetType: User::class,
                        targetId: $user->id,
                        targetLabel: $user->email,
                        metadata: ['method' => 'microsoft_oauth', 'reason' => 'account_deactivated']
                    );

                    return redirect()->route('login')->with('error', 'Your account is deactivated. Please contact an administrator.');
                }

                if ($user->locked_until && $user->locked_until->isFuture()) {
                    AuditLogger::log(
                        event: 'security.lockout',
                        action: 'blocked',
                        request: $request,
                        userId: $user->id,
                        targetType: User::class,
                        targetId: $user->id,
                        targetLabel: $user->email,
                        metadata: ['reason' => 'still_locked', 'method' => 'microsoft_oauth']
                    );

                    return redirect()->route('login')->with('error', 'Your account is temporarily locked. Please try again later.');
                }

                $emailToPersist = $user->email;
                if (strcasecmp((string) $user->email, $incomingEmail) !== 0) {
                    $emailTaken = User::query()
                        ->whereRaw('LOWER(email) = ?', [strtolower($incomingEmail)])
                        ->where('id', '!=', $user->id)
                        ->exists();

                    if (! $emailTaken) {
                        $emailToPersist = $incomingEmail;
                    }
                }

                $user->forceFill([
                    'microsoft_id' => $microsoftId,
                    'name' => $microsoftUser->getName() ?: $user->name,
                    'email' => $emailToPersist,
                    'avatar' => $microsoftUser->getAvatar() ?? $user->avatar,
                    'department' => $microsoftUser->user['department'] ?? $user->department,
                    'job_title' => $microsoftUser->user['jobTitle'] ?? $user->job_title,
                    'last_login_at' => now(),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'failed_login_attempts' => 0,
                    'locked_until' => null,
                ])->save();
            } else {
                $user = User::create([
                    'microsoft_id' => $microsoftId,
                    'name' => $microsoftUser->getName() ?: $incomingEmail,
                    'email' => $incomingEmail,
                    'avatar' => $microsoftUser->getAvatar() ?? null,
                    'department' => $microsoftUser->user['department'] ?? null,
                    'job_title' => $microsoftUser->user['jobTitle'] ?? null,
                    'is_active' => true,
                    'last_login_at' => now(),
                    'email_verified_at' => now(),
                ]);
            }

            if ($user->roles()->count() === 0) {
                $defaultRole = Role::query()->where('slug', 'user')->first();
                if ($defaultRole) {
                    $user->roles()->attach($defaultRole->id);
                }
            }

            Auth::login($user);
            $request->session()->regenerate();

            SsoSession::create([
                'user_id' => $user->id,
                'application_id' => null,
                'session_token' => Str::random(64),
                'expires_at' => now()->addHours(8),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity' => now(),
            ]);

            AuditLogger::log(
                event: 'auth.login',
                action: 'success',
                request: $request,
                userId: $user->id,
                targetType: User::class,
                targetId: $user->id,
                targetLabel: $user->email,
                metadata: ['method' => 'microsoft_oauth']
            );

            return redirect()->intended(route('dashboard'));
        } catch (Throwable $e) {
            Log::error('Microsoft OAuth authentication failed.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            AuditLogger::log(
                event: 'auth.login',
                action: 'failed',
                request: $request,
                userId: null,
                targetType: User::class,
                targetId: null,
                targetLabel: null,
                metadata: [
                    'method' => 'microsoft_oauth',
                    'error' => $e->getMessage(),
                ]
            );

            return redirect()->route('login')->with('error', 'Failed to authenticate with Microsoft. Please try again or contact an administrator.');
        }
    }
}
