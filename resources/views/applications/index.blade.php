@extends('layouts.app')

@section('content')
    <div class="card mb-16">
        <div class="row-between">
            <div>
                <h2 class="heading-reset">Applications</h2>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Manage OAuth client credentials, callback URIs, and role-based access.</p>
            </div>
            <a class="btn" href="{{ route('applications.create') }}">+ Register Application</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('applications.index') }}" class="mb-16 form-inline">
            <input class="input" type="text" name="q" value="{{ $search }}" placeholder="Search name, slug, or client ID">
            <button class="btn btn-secondary" type="submit">Search</button>
            @if($search !== '')
                <a class="btn btn-secondary" href="{{ route('applications.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Application</th>
                        <th>Client ID</th>
                        <th>Redirect URI</th>
                        <th>Allowed User Type</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $application)
                        <tr>
                            <td>
                                <div class="text-strong">{{ $application->name }}</div>
                                <div class="muted text-xs mono">{{ $application->slug }}</div>
                            </td>
                            <td><span class="code-pill" title="{{ $application->client_id }}">{{ \Illuminate\Support\Str::limit($application->client_id, 18) }}</span></td>
                            <td><span class="muted text-xs mono" title="{{ $application->redirect_uri }}">{{ \Illuminate\Support\Str::limit($application->redirect_uri, 38) }}</span></td>
                            <td>
                                @if(!empty($application->allowed_user_types))
                                    <div class="flex" style="gap:4px;">
                                        @foreach($application->allowed_user_types as $userType)
                                            <span class="badge badge-blue">{{ ucfirst($userType) }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="muted text-xs">All user types</span>
                                @endif
                            </td>
                            <td class="text-strong">{{ $application->roles_count }}</td>
                            <td>
                                @if($application->is_active)
                                    <span class="badge badge-green">Active</span>
                                @else
                                    <span class="badge badge-red">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-secondary" href="{{ route('applications.view', $application) }}">View</a>
                                    <a class="btn btn-secondary" href="{{ route('applications.edit', $application) }}">Edit</a>
                                    <form method="POST" action="{{ route('applications.destroy', $application) }}" class="inline-form" onsubmit="return confirm('Delete this application?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-warning" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted text-center p-20">No applications found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-14">{{ $applications->links() }}</div>
    </div>
@endsection
