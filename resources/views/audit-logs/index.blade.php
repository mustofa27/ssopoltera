@extends('layouts.app')

@section('content')
    <div class="card mb-16">
        <div class="row-between">
            <div>
                <h2 class="heading-reset">Audit Logs</h2>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Track authentication events, OAuth decisions, and administrative changes.</p>
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-16 form-inline">
            <input class="input" type="text" name="q" value="{{ $search }}" placeholder="Search event, user, target, IP">

            <select class="input" name="event">
                <option value="">All Events</option>
                @foreach($events as $eventName)
                    <option value="{{ $eventName }}" {{ $event === $eventName ? 'selected' : '' }}>{{ $eventName }}</option>
                @endforeach
            </select>

            <select class="input" name="action">
                <option value="">All Actions</option>
                @foreach($actions as $actionName)
                    <option value="{{ $actionName }}" {{ $action === $actionName ? 'selected' : '' }}>{{ $actionName }}</option>
                @endforeach
            </select>

            <select class="input" name="target_type">
                <option value="">All Targets</option>
                @foreach($targetTypes as $type)
                    <option value="{{ $type }}" {{ $targetType === $type ? 'selected' : '' }}>{{ class_basename($type) }}</option>
                @endforeach
            </select>

            <button class="btn btn-secondary" type="submit">Filter</button>
            @if($search !== '' || $event !== '' || $action !== '' || $targetType !== '')
                <a class="btn btn-secondary" href="{{ route('audit-logs.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>IP</th>
                        <th>Metadata</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $actionLower = strtolower((string) $log->action);
                            $actionBadge = match (true) {
                                str_contains($actionLower, 'fail')
                                    || str_contains($actionLower, 'block')
                                    || str_contains($actionLower, 'denied')
                                    || str_contains($actionLower, 'reject')
                                    || str_contains($actionLower, 'revok')
                                    || str_contains($actionLower, 'delete')
                                    || str_contains($actionLower, 'deactivat') => 'badge-red',
                                str_contains($actionLower, 'success')
                                    || str_contains($actionLower, 'creat')
                                    || str_contains($actionLower, 'issu')
                                    || str_contains($actionLower, 'complet')
                                    || str_contains($actionLower, 'activat') => 'badge-green',
                                str_contains($actionLower, 'expir')
                                    || str_contains($actionLower, 'regenerat')
                                    || str_contains($actionLower, 'updat')
                                    || str_contains($actionLower, 'refresh') => 'badge-amber',
                                default => 'badge-blue',
                            };
                        @endphp
                        <tr>
                            <td class="mono">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>
                                @if($log->user)
                                    <div class="text-strong">{{ $log->user->name }}</div>
                                    <div class="muted text-xs">{{ $log->user->email }}</div>
                                @else
                                    <span class="muted">System / Guest</span>
                                @endif
                            </td>
                            <td><span class="code-pill">{{ $log->event }}</span></td>
                            <td><span class="badge {{ $actionBadge }}">{{ $log->action }}</span></td>
                            <td>
                                <div class="text-strong">{{ $log->target_label ?: '—' }}</div>
                                <div class="muted text-xs">
                                    {{ $log->target_type ? class_basename($log->target_type) : '—' }}
                                    {{ $log->target_id ? '#' . $log->target_id : '' }}
                                </div>
                            </td>
                            <td class="mono">{{ $log->ip_address ?: '—' }}</td>
                            <td>
                                @if(! empty($log->metadata))
                                    <details class="details-json">
                                        <summary>Inspect JSON</summary>
                                        <pre>{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted text-center p-20">No audit logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-14">{{ $logs->links() }}</div>
    </div>
@endsection
