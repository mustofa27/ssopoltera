<?php

namespace App\Support;

use App\Jobs\NotifyApplicationLogoutJob;
use App\Models\Application;
use App\Models\SsoSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SingleLogoutService
{
    /**
     * Revoke all sessions for a user and queue logout notifications to connected applications.
     *
     * @return array<string, mixed>
     */
    public function execute(User $user, Request $request, string $method, ?int $sourceApplicationId = null): array
    {
        $sessions = SsoSession::query()
            ->where('user_id', $user->id)
            ->get(['id', 'application_id']);

        $applicationIds = $sessions
            ->pluck('application_id')
            ->filter()
            ->unique()
            ->values();

        $applications = Application::query()
            ->whereIn('id', $applicationIds)
            ->when($sourceApplicationId, fn ($query) => $query->where('id', '!=', $sourceApplicationId))
            ->whereNotNull('logout_uri')
            ->where('logout_uri', '!=', '')
            ->get(['id', 'slug', 'logout_uri']);

        $occurredAt = now()->toIso8601String();
        $queued = 0;

        foreach ($applications as $application) {
            NotifyApplicationLogoutJob::dispatch(
                applicationId: $application->id,
                userId: $user->id,
                userEmail: $user->email,
                method: $method,
                occurredAt: $occurredAt,
            );
            $queued++;
        }

        $revokedCount = $sessions->count();
        SsoSession::query()->where('user_id', $user->id)->delete();
        $revokedWebSessions = $this->invalidateWebSessionsForUser($user->id);

        AuditLogger::log(
            event: 'sso.single_logout',
            action: 'completed',
            request: $request,
            userId: $user->id,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: [
                'method' => $method,
                'revoked_sessions' => $revokedCount,
                'revoked_web_sessions' => $revokedWebSessions,
                'queued_notifications' => $queued,
            ]
        );

        return [
            'revoked_sessions' => $revokedCount,
            'revoked_web_sessions' => $revokedWebSessions,
            'notified_applications' => $queued,
            'queued_notifications' => $queued,
            'failed_notifications' => 0,
        ];
    }

    public function invalidateWebSessionsForUser(int $userId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->where('user_id', $userId)->delete();
    }

    public function invalidateAllWebSessions(?string $exceptSessionId = null): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)
            ->when($exceptSessionId !== null && $exceptSessionId !== '', fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
