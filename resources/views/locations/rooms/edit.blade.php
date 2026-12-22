@extends('layouts.app')

@section('title', 'Edit Room - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/locations.css') }}">
@endpush

@section('content')
<div class="loc-shell">
    @include('partials.navbar')

    <main class="loc-main loc-main-narrow">
        <div class="loc-header-row">
            <div class="loc-title-block">
                <h1>Edit Room</h1>
                <p>{{ $building->name }} &bull; {{ $room->label() }}</p>
            </div>
            <a href="{{ route('locations.index') }}" class="loc-btn loc-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Locations
            </a>
        </div>

        @if ($errors->any())
            <div class="loc-alert loc-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Please correct the highlighted fields below.</span>
            </div>
        @endif

        <div class="loc-panel">
            <form method="POST" action="{{ route('locations.rooms.update', [$building, $room]) }}">
                @csrf
                @method('PUT')

                @include('locations.partials.room-form', ['room' => $room, 'editingRoom' => true])

                <div class="loc-form-footer">
                    <a href="{{ route('locations.index') }}" class="loc-btn loc-btn-outline">Cancel</a>
                    <button type="submit" class="loc-btn loc-btn-primary">
                        <i class="fas fa-save"></i> Save Room
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
