@extends('layouts.app')

@section('title', 'Edit Shift - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/shifts.css') }}">
@endpush

@section('content')
<div class="sh-shell">
    @include('partials.navbar')

    <main class="sh-main sh-main-narrow">
        <div class="sh-header-row">
            <div class="sh-title-block">
                <h1>Edit Shift</h1>
            </div>
        </div>

        @include('shifts._form')
    </main>
</div>
@endsection
