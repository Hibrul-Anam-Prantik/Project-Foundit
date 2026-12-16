@extends('layouts.app')
@section('title', 'Update Ban - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/bans.css') }}">@endpush
@section('content')
<div class="bn-shell">
    @include('partials.navbar')
    <main class="bn-main bn-narrow">
        <h1>Update Ban Record</h1>
        @include('bans.partials.form', ['action' => route('bans.update', $ban), 'ban' => $ban, 'editing' => true])
    </main>
</div>
@endsection
