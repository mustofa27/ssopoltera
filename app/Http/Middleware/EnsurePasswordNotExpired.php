<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordNotExpired
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        if ($request->routeIs('profile.edit', 'profile.password', 'logout')) {
            return $next($request);
        }

        $expirationDays = (int) config('security.password_policy.expiration_days', 90);

        if ($expirationDays <= 0) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || empty($user->password) || ! empty($user->microsoft_id)) {
            return $next($request);
        }

        $changedAt = $user->password_changed_at ?? $user->created_at;

        if ($changedAt && $changedAt->lt(now()->subDays($expirationDays))) {
            AuditLogger::log(
                event: 'security.password_policy',
                action: 'expired',
                request: $request,
                userId: $user->id,
                targetType: User::class,
                targetId: $user->id,
                targetLabel: $user->email,
                metadata: ['expiration_days' => $expirationDays]
            );

            return redirect()
                ->route('profile.edit')
                ->with('error', 'Your password has expired. Please update your password to continue.');
        }

        return $next($request);
    }
}
