@extends('layouts.app')

@section('content')
    <div class="card">
        <h2 class="heading-top-reset">Authorization Error</h2>
        <p class="muted mt-8">The authorization request could not be completed.</p>

        <div class="alert alert-error mt-14">
            <div class="text-strong">{{ $error ?? 'invalid_request' }}</div>
            <div class="mt-4">{{ $errorDescription ?? 'The client application or redirect URI is invalid.' }}</div>
        </div>

        <div class="flex mt-14">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Back to Portal</a>
        </div>
    </div>
@endsection
