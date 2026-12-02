@extends('layouts.app')

@section('content')
    @php
        $currentUser = auth()->user();
        $userRoles = $currentUser ? $currentUser->roles : collect();
    @endphp

    <div class="card mb-20">
        <div class="row-between">
            <div>
                <h2 class="heading-reset">Welcome back, {{ $currentUser?->name ?? 'User' }}</h2>
                <p class="muted mt-4" style="margin-bottom:0;">
                    Access your campus applications and manage your identity from one place.
                </p>
            </div>
            <div class="flex">
                @foreach($userRoles as $role)
                    <span class="badge badge-indigo">{{ $role->name }}</span>
                @endforeach
                <a class="btn btn-secondary btn-sm" href="{{ route('profile.edit') }}">My Profile</a>
            </div>
        </div>
    </div>

    @if($showAdminStats)
        <div class="grid grid-3 mb-20">
            @if($currentUser?->hasPermission('manage_users'))
                <a class="stat-card" href="{{ route('users.index') }}">
            @else
                <div class="stat-card">
            @endif
                <div class="stat-header">
                    <span class="stat-label">Total Users</span>
                    <span class="stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format((int) $userCount) }}</div>
                <div class="stat-meta"><span class="text-green text-strong">{{ number_format((int) $activeUserCount) }}</span> active accounts</div>
            @if($currentUser?->hasPermission('manage_users'))
                </a>
            @else
                </div>
            @endif

            @if($currentUser?->hasPermission('manage_roles'))
                <a class="stat-card" href="{{ route('roles.index') }}">
            @else
                <div class="stat-card">
            @endif
                <div class="stat-header">
                    <span class="stat-label">Roles</span>
                    <span class="stat-icon" aria-hidden="true" style="background:#ede9fe; color:#6d28d9;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format((int) $roleCount) }}</div>
                <div class="stat-meta">RBAC permission groups</div>
            @if($currentUser?->hasPermission('manage_roles'))
                </a>
            @else
                </div>
            @endif

            @if($currentUser?->hasPermission('manage_applications'))
                <a class="stat-card" href="{{ route('applications.index') }}">
            @else
                <div class="stat-card">
            @endif
                <div class="stat-header">
                    <span class="stat-label">Applications</span>
                    <span class="stat-icon" aria-hidden="true" style="background:#dcfce7; color:#15803d;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    </span>
                </div>
                <div class="stat-value">{{ number_format((int) $applicationCount) }}</div>
                <div class="stat-meta"><span class="text-strong">{{ number_format((int) $accessibleApplicationCount) }}</span> accessible to you</div>
            @if($currentUser?->hasPermission('manage_applications'))
                </a>
            @else
                </div>
            @endif
        </div>
    @endif

    <div class="card">
        <div class="row-between mb-16">
            <div>
                <h3 class="heading-reset">Registered Applications</h3>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Launch any connected campus application directly from the portal.</p>
            </div>
            @if($currentUser?->hasPermission('manage_applications'))
                <a class="btn btn-secondary btn-sm" href="{{ route('applications.create') }}">+ Register App</a>
            @endif
        </div>

        @if($availableApplications->isEmpty())
            <div class="card-soft text-center p-20">
                <div class="text-strong">No active applications available</div>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Applications assigned to your role will appear here once registered.</p>
            </div>
        @else
            <div class="grid">
                @foreach($availableApplications as $application)
                    @php
                        $appMonogram = strtoupper(mb_substr(trim((string) $application->name), 0, 2)) ?: 'AP';
                        $isAssigned = (bool) $application->getAttribute('is_accessible');
                    @endphp
                    <div class="app-card">
                        <div>
                            <div class="row-between">
                                <div class="flex" style="min-width:0; flex:1; gap:12px;">
                                    <div class="app-avatar" aria-hidden="true">{{ $appMonogram }}</div>
                                    <div style="min-width:0; flex:1;">
                                        <h4 class="heading-reset">{{ $application->name }}</h4>
                                        <div class="muted text-xs mono mt-4">{{ $application->slug }}</div>
                                    </div>
                                </div>
                                <span class="badge {{ $isAssigned ? 'badge-green' : 'badge-blue' }}">
                                    {{ $isAssigned ? 'Assigned' : 'Available' }}
                                </span>
                            </div>

                            <p class="muted text-sm mt-14" style="margin-bottom:8px;">
                                {{ $application->description ?: 'Connected campus SSO application.' }}
                            </p>
                            <div class="code-pill" style="max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                {{ $application->getAttribute('launch_url') }}
                            </div>
                        </div>

                        <div class="flex mt-4">
                            <a class="btn btn-sm" href="{{ $application->getAttribute('launch_url') }}" target="_blank" rel="noopener noreferrer">
                                <span>Open App</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
