@extends('layouts.app')

@section('title', 'Add Room - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/locations.css') }}">
@endpush

@section('content')
<div class="loc-shell">
    @include('partials.navbar')

    <main class="loc-main loc-main-narrow">
        <div class="loc-header-row">
            <div class="loc-title-block">
                <h1>Add Room</h1>
                <p>Pick a building, then enter the floor and room code.</p>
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
            @if ($buildings->isEmpty())
                <p class="loc-room-empty">There are no buildings yet, so a room cannot be added.</p>
            @else
                <form method="POST" action="{{ route('locations.rooms.store') }}">
                    @csrf

                    <div class="loc-field loc-field-block">
                        <label for="building_id">Building <span class="loc-required">*</span></label>
                        <select id="building_id" name="building_id" required>
                            <option value="">Select a building</option>
                            @foreach ($buildings as $building)
                                <option value="{{ $building->id }}" @selected(old('building_id') == $building->id)>
                                    {{ $building->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('building_id')
                            <div class="loc-field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('locations.partials.room-form')

                    <div class="loc-form-footer">
                        <a href="{{ route('locations.index') }}" class="loc-btn loc-btn-outline">Cancel</a>
                        <button type="submit" class="loc-btn loc-btn-accent">
                            <i class="fas fa-plus"></i> Add Room
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </main>
</div>
@endsection
