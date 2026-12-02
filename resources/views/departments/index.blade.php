@extends('layouts.app')

@section('content')
    <div class="card mb-16">
        <div class="row-between">
            <div>
                <h2 class="heading-reset">Departments</h2>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Organize academic departments, department heads, and affiliated users.</p>
            </div>
            <a class="btn" href="{{ route('departments.create') }}">+ Create Department</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('departments.index') }}" class="mb-16 form-inline">
            <input class="input" type="text" name="q" value="{{ $search }}" placeholder="Search name or code">
            <button class="btn btn-secondary" type="submit">Search</button>
            @if($search !== '')
                <a class="btn btn-secondary" href="{{ route('departments.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Head</th>
                        <th>Status</th>
                        <th>Programs</th>
                        <th>Affiliations</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $department)
                        <tr>
                            <td><span class="code-pill">{{ $department->code }}</span></td>
                            <td class="text-strong">{{ $department->name }}</td>
                            <td>{{ $department->head?->name ?: '—' }}</td>
                            <td>
                                @if($department->is_active)
                                    <span class="badge badge-green">Active</span>
                                @else
                                    <span class="badge badge-red">Inactive</span>
                                @endif
                            </td>
                            <td>{{ $department->program_studies_count }}</td>
                            <td>{{ $department->user_affiliations_count }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-secondary" href="{{ route('departments.view', $department) }}">View</a>
                                    <a class="btn btn-secondary" href="{{ route('departments.affiliations.create', $department) }}">Attach User</a>
                                    <a class="btn btn-secondary" href="{{ route('departments.edit', $department) }}">Edit</a>
                                    <form method="POST" action="{{ route('departments.destroy', $department) }}" class="inline-form" onsubmit="return confirm('Delete this department?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-warning" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="muted text-center p-20">No departments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-14">{{ $departments->links() }}</div>
    </div>
@endsection
