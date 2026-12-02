<?php

use App\Models\OAuthAuthorizationCode;
use App\Models\SsoSession;
use App\Support\MicrosoftProfileSyncService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('profile-sync:microsoft', function (MicrosoftProfileSyncService $service) {
    $summary = $service->syncAllMicrosoftUsers();

    $this->info("Profile synchronization complete. Total: {$summary['total']} | Success: {$summary['success']} | Failed: {$summary['failed']}");
})->purpose('Synchronize Microsoft-linked user profiles from Microsoft Graph');

Artisan::command('profile-import:microsoft', function (MicrosoftProfileSyncService $service) {
    $summary = $service->importAllMicrosoftUsers();

    $this->info("Microsoft import complete. Total: {$summary['total']} | Created: {$summary['created']} | Updated: {$summary['updated']} | Skipped: {$summary['skipped']} | Failed: {$summary['failed']}");
    $this->line("Pages processed: {$summary['pages_processed']} | Config page size: {$summary['config_page_size']} | Config limit: {$summary['config_limit']}");

    if (! empty($summary['message'])) {
        $this->warn($summary['message']);
    }
})->purpose('Import and update tenant users from Microsoft Graph');

Artisan::command('sso:prune-expired', function () {
    $deletedCodes = OAuthAuthorizationCode::query()
        ->where(function ($query) {
            $query
                ->where('expires_at', '<=', now())
                ->orWhereNotNull('used_at');
        })
        ->delete();

    $refreshTtlMinutes = (int) config('security.sso.refresh_token_ttl_minutes', 43200);
    $refreshCutoff = $refreshTtlMinutes > 0
        ? now()->subMinutes($refreshTtlMinutes)
        : now();

    $deletedSessions = SsoSession::query()
        ->where('expires_at', '<=', now())
        ->where(function ($query) use ($refreshCutoff) {
            $query
                ->whereNull('refresh_token_hash')
                ->orWhere('created_at', '<=', $refreshCutoff);
        })
        ->delete();

    $this->info("Pruned {$deletedCodes} expired/used OAuth authorization code(s) and {$deletedSessions} stale SSO session(s).");
})->purpose('Prune expired or used OAuth authorization codes and stale SSO sessions');

Schedule::command('sso:prune-expired')->daily();
