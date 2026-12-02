<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Role;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        /** @var User|null $currentUser */
        $currentUser = auth()->user();
        $currentUser?->loadMissing('roles:id,slug,permissions');

        $showAdminStats = $currentUser
            ? (
                $currentUser->hasPermission(RolePermissions::MANAGE_USERS)
                || $currentUser->hasPermission(RolePermissions::MANAGE_ROLES)
                || $currentUser->hasPermission(RolePermissions::MANAGE_APPLICATIONS)
                || $currentUser->hasPermission(RolePermissions::MANAGE_SESSIONS)
                || $currentUser->hasPermission(RolePermissions::VIEW_AUDIT_LOGS)
            )
            : false;

        $userRoleIds = $currentUser
            ? $currentUser->roles->pluck('id')->all()
            : [];

        $registeredApplications = Application::query()
            ->with('roles:id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $availableApplications = $registeredApplications
            ->filter(function (Application $application) use ($currentUser) {
                return $currentUser ? $application->allowsUserType($currentUser->user_type) : false;
            })
            ->map(function (Application $application) use ($currentUser, $userRoleIds) {
                $hasMatchingRole = $currentUser !== null
                    && $application->roles->pluck('id')->intersect($userRoleIds)->isNotEmpty();

                $application->setAttribute('is_accessible', $hasMatchingRole);
                $application->setAttribute('launch_url', $this->resolveLaunchUrl((string) $application->redirect_uri));

                return $application;
            })
            ->values();

        $accessibleApplications = $availableApplications->filter(fn (Application $application) => (bool) $application->getAttribute('is_accessible'));

        return view('dashboard', [
            'showAdminStats' => $showAdminStats,
            'userCount' => $showAdminStats ? User::count() : null,
            'activeUserCount' => $showAdminStats ? User::where('is_active', true)->count() : null,
            'roleCount' => $showAdminStats ? Role::count() : null,
            'applicationCount' => $showAdminStats ? Application::count() : null,
            'availableApplications' => $availableApplications,
            'accessibleApplicationCount' => $accessibleApplications->count(),
        ]);
    }

    private function resolveLaunchUrl(string $redirectUri): string
    {
        $parts = parse_url($redirectUri);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return $redirectUri;
        }

        $baseUrl = $parts['scheme'].'://'.$parts['host'];

        if (! empty($parts['port'])) {
            $baseUrl .= ':'.$parts['port'];
        }

        return $baseUrl;
    }
}
