@extends('layouts.app')

@section('content')
    <div class="card mb-16">
        <div class="row-between">
            <div>
                <h2 class="heading-reset">Program Studies</h2>
                <p class="muted text-sm mt-4" style="margin-bottom:0;">Manage study programs, academic degrees, program heads, and user affiliations.</p>
            </div>
            <a class="btn" href="{{ route('program-studies.create') }}">+ Create Program Study</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('program-studies.index') }}" class="mb-16 form-inline">
            <input class="input" type="text" name="q" value="{{ $search }}" placeholder="Search name, code, degree">
            <button class="btn btn-secondary" type="submit">Search</button>
            @if($search !== '')
                <a class="btn btn-secondary" href="{{ route('program-studies.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Head</th>
                        <th>Degree</th>
                        <th>Status</th>
                        <th>Affiliations</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programStudies as $programStudy)
                        <tr>
                            <td><span class="code-pill">{{ $programStudy->code }}</span></td>
                            <td class="text-strong">{{ $programStudy->name }}</td>
                            <td>{{ $programStudy->department?->name ?: '—' }}</td>
                            <td>{{ $programStudy->head?->name ?: '—' }}</td>
                            <td>
                                @if($programStudy->academic_degree)
                                    <span class="badge badge-indigo">{{ $programStudy->academic_degree }}</span>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($programStudy->is_active)
                                    <span class="badge badge-green">Active</span>
                                @else
                                    <span class="badge badge-red">Inactive</span>
                                @endif
                            </td>
                            <td>{{ $programStudy->user_affiliations_count }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-secondary" href="{{ route('program-studies.view', $programStudy) }}">View</a>
                                    <a class="btn btn-secondary" href="{{ route('program-studies.affiliations.create', $programStudy) }}">Attach User</a>
                                    <a class="btn btn-secondary" href="{{ route('program-studies.edit', $programStudy) }}">Edit</a>
                                    <form method="POST" action="{{ route('program-studies.destroy', $programStudy) }}" class="inline-form" onsubmit="return confirm('Delete this program study?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-warning" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted text-center p-20">No program studies found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-14">{{ $programStudies->links() }}</div>
    </div>
@endsection
