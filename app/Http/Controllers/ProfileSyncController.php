<?php

namespace App\Http\Controllers;

use App\Jobs\ImportMicrosoftUsersJob;
use App\Jobs\SyncMicrosoftUsersJob;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\MicrosoftProfileSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ProfileSyncController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->whereNotNull('microsoft_id')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('job_title', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'linked' => User::whereNotNull('microsoft_id')->count(),
            'synced_today' => User::whereNotNull('microsoft_synced_at')->where('microsoft_synced_at', '>=', now()->startOfDay())->count(),
            'sync_errors' => User::whereNotNull('microsoft_sync_error')->count(),
        ];

        $importStatus = Cache::get($this->importStatusCacheKey($request->user()?->id));
        $syncStatus = Cache::get($this->syncStatusCacheKey($request->user()?->id));

        return view('profile-sync.index', compact('users', 'stats', 'search', 'importStatus', 'syncStatus'));
    }

    public function importAll(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;
        $cacheKey = $this->importStatusCacheKey($userId);

        Cache::put($cacheKey, [
            'status' => 'running',
            'started_at' => now()->toDateTimeString(),
            'summary' => null,
            'error' => null,
        ], now()->addHours(2));

        ImportMicrosoftUsersJob::dispatch($userId, $cacheKey);

        return back()->with('success', 'Microsoft tenant import has been queued. Refresh this page shortly to see the final summary.');
    }

    public function syncAll(Request $request): RedirectResponse
    {
        $userId = $request->user()?->id;
        $cacheKey = $this->syncStatusCacheKey($userId);

        Cache::put($cacheKey, [
            'status' => 'running',
            'started_at' => now()->toDateTimeString(),
            'summary' => null,
            'error' => null,
        ], now()->addHours(2));

        SyncMicrosoftUsersJob::dispatch($userId, $cacheKey);

        return back()->with('success', 'Microsoft profile synchronization has been queued. Refresh this page shortly to see the final summary.');
    }

    public function syncUser(Request $request, User $user, MicrosoftProfileSyncService $service): RedirectResponse
    {
        $result = $service->syncUser($user);

        AuditLogger::log(
            event: 'profile.sync',
            action: $result['success'] ? 'sync_user_success' : 'sync_user_failed',
            request: $request,
            targetType: User::class,
            targetId: $user->id,
            targetLabel: $user->email,
            metadata: ['message' => $result['message']]
        );

        if ($result['success']) {
            return back()->with('success', "{$user->email}: {$result['message']}");
        }

        return back()->with('error', "{$user->email}: {$result['message']}");
    }

    private function importStatusCacheKey(?int $userId): string
    {
        return 'profile-sync:microsoft-import-status:'.($userId ?? 'guest');
    }

    private function syncStatusCacheKey(?int $userId): string
    {
        return 'profile-sync:microsoft-sync-status:'.($userId ?? 'guest');
    }
}
