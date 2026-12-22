@extends('layouts.app')
@section('title', 'User Bans - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/bans.css') }}">@endpush
@section('content')
<div class="bn-shell">
    @include('partials.navbar')
    <main class="bn-main">
        <div class="bn-header">
            <div><h1>User Bans</h1><p>Manage users blocked from submitting new reports or claims.</p></div>
            <a class="bn-btn bn-btn-primary" href="{{ route('bans.create') }}">Create Ban</a>
        </div>
        @if(session('status_message'))<div class="bn-alert">{{ session('status_message') }}</div>@endif
        @if($bans->isEmpty())
            <div class="bn-empty"><h2>No ban records yet</h2><p>Create a ban record to block an abusive user from new report submissions.</p></div>
        @else
            <div class="bn-table-wrap">
                <table class="bn-table">
                    <thead><tr><th>User</th><th>Reason</th><th>Duration</th><th>Expires</th><th>Status</th><th>Issued by</th><th>Actions</th></tr></thead>
                    <tbody>
                        @foreach($bans as $ban)
                            <tr>
                                <td>{{ $ban->user->name }}<small>{{ $ban->user->email }}</small></td>
                                <td>{{ $ban->reason }}</td>
                                <td>{{ $ban->durationLabel() }}</td>
                                <td>{{ $ban->expires_at?->format('M d, Y h:i A') ?? 'Never' }}</td>
                                <td><span class="bn-status {{ $ban->is_active ? 'is-active' : 'is-expired' }}">{{ $ban->is_active ? 'Active' : 'Expired' }}</span></td>
                                <td>{{ $ban->createdBy?->name ?? 'System' }}</td>
                                <td>
                                    <div class="bn-actions">
                                        <a class="bn-btn bn-btn-outline" href="{{ route('bans.edit', $ban) }}">Edit</a>
                                        <form method="POST" action="{{ route('bans.destroy', $ban) }}" onsubmit="return confirm('Remove this ban? The user may submit reports again.');">
                                            @csrf @method('DELETE')
                                            <button class="bn-btn bn-btn-danger" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $bans->links() }}
        @endif
    </main>
</div>
@endsection
