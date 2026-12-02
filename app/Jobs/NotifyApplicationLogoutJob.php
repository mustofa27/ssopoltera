<?php

namespace App\Jobs;

use App\Models\Application;
use App\Support\AuditLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class NotifyApplicationLogoutJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [5, 15, 30];

    public function __construct(
        public readonly int $applicationId,
        public readonly int $userId,
        public readonly string $userEmail,
        public readonly string $method,
        public readonly string $occurredAt,
    ) {}

    public function handle(): void
    {
        $application = Application::query()->find($this->applicationId);

        if (! $application || empty($application->logout_uri)) {
            return;
        }

        $payload = [
            'event' => 'sso.single_logout',
            'user_id' => $this->userId,
            'user_email' => $this->userEmail,
            'application_slug' => $application->slug,
            'occurred_at' => $this->occurredAt,
            'source' => config('app.url'),
            'method' => $this->method,
        ];

        $signature = hash_hmac('sha256', (string) json_encode($payload), $application->client_secret);

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->withHeaders([
                    'X-SSO-Event' => 'single_logout',
                    'X-SSO-Signature' => $signature,
                ])
                ->post($application->logout_uri, $payload);

            if (! $response->successful()) {
                AuditLogger::log(
                    event: 'sso.single_logout',
                    action: 'notify_failed',
                    request: null,
                    userId: $this->userId,
                    targetType: Application::class,
                    targetId: $application->id,
                    targetLabel: $application->slug,
                    metadata: [
                        'status' => $response->status(),
                        'logout_uri' => $application->logout_uri,
                        'attempt' => $this->attempts(),
                    ]
                );
            }
        } catch (Throwable $exception) {
            AuditLogger::log(
                event: 'sso.single_logout',
                action: 'notify_failed',
                request: null,
                userId: $this->userId,
                targetType: Application::class,
                targetId: $application->id,
                targetLabel: $application->slug,
                metadata: [
                    'error' => $exception->getMessage(),
                    'logout_uri' => $application->logout_uri,
                    'attempt' => $this->attempts(),
                ]
            );

            throw $exception;
        }
    }
}
