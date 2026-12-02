<?php

namespace App\Jobs;

use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MicrosoftProfileSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ImportMicrosoftUsersJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public readonly ?int $initiatedByUserId,
        public readonly string $cacheKey,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('microsoft-profile-import'))->dontRelease(),
        ];
    }

    public function handle(MicrosoftProfileSyncService $service): void
    {
        $existingStatus = Cache::get($this->cacheKey);
        $startedAt = is_array($existingStatus)
            ? ($existingStatus['started_at'] ?? now()->toDateTimeString())
            : now()->toDateTimeString();

        try {
            $summary = $service->importAllMicrosoftUsers();

            Cache::put($this->cacheKey, [
                'status' => 'completed',
                'started_at' => $startedAt,
                'finished_at' => now()->toDateTimeString(),
                'summary' => $summary,
                'error' => null,
            ], now()->addHours(2));

            AuditLogger::log(
                event: 'profile.sync',
                action: 'import_all',
                request: null,
                userId: $this->initiatedByUserId,
                targetType: User::class,
                metadata: $summary
            );
        } catch (Throwable $e) {
            Cache::put($this->cacheKey, [
                'status' => 'failed',
                'started_at' => $startedAt,
                'finished_at' => now()->toDateTimeString(),
                'summary' => null,
                'error' => $e->getMessage(),
            ], now()->addHours(2));

            AuditLogger::log(
                event: 'profile.sync',
                action: 'import_all_failed',
                request: null,
                userId: $this->initiatedByUserId,
                targetType: User::class,
                metadata: ['error' => $e->getMessage()]
            );

            throw $e;
        }
    }
}
