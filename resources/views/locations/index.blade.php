@extends('layouts.app')

@section('title', 'Campus Locations - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/locations.css') }}">
@endpush

@section('content')
<div class="loc-shell">
    @include('partials.navbar')

    <main class="loc-main">
        <div class="loc-header-row">
            <div class="loc-title-block">
                <h1>Campus Locations</h1>
                <p>Buildings, floors, and rooms used across the FoundIT portal.</p>
            </div>

            <a href="{{ route('locations.rooms.create') }}" class="loc-btn loc-btn-accent">
                <i class="fas fa-plus"></i> Add Location
            </a>
        </div>

        @if (session('status_message'))
            <div class="loc-alert loc-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <!-- Summary Cards -->
        <section class="loc-stats-grid" aria-label="Campus location summary">
            <div class="loc-stat-card buildings">
                <div class="loc-stat-label">Buildings</div>
                <div class="loc-stat-value">{{ $counts['buildings'] }}</div>
            </div>
            <div class="loc-stat-card rooms">
                <div class="loc-stat-label">Rooms</div>
                <div class="loc-stat-value">{{ $counts['rooms'] }}</div>
            </div>
            <div class="loc-stat-card floors">
                <div class="loc-stat-label">Floors Used</div>
                <div class="loc-stat-value">{{ $counts['floors'] }}</div>
            </div>
        </section>

        @if ($buildings->isEmpty())
            <div class="loc-empty">
                <i class="fas fa-building"></i>
                <h3>No campus locations yet</h3>
                <p>A building must exist before rooms can be added.</p>
            </div>
        @else
            <section class="loc-grid">
                @foreach ($buildings as $building)
                    <article class="loc-card">
                        <div class="loc-card-top">
                            <div>
                                <h2 class="loc-card-title">{{ $building->name }}</h2>
                            </div>

                            <span class="loc-room-count">
                                {{ $building->rooms_count }} {{ $building->rooms_count === 1 ? 'room' : 'rooms' }}
                            </span>
                        </div>

                        @if ($building->rooms->isEmpty())
                            <p class="loc-room-empty">No rooms added yet.</p>
                        @else
                            <ul class="loc-room-list">
                                @foreach ($building->rooms as $room)
                                    <li class="loc-room">
                                        <span class="loc-room-label">
                                            <i class="fas fa-door-open"></i>
                                            {{ $room->label() }}
                                        </span>

                                        <div class="loc-room-actions">
                                            <a
                                                href="{{ route('locations.rooms.edit', [$building, $room]) }}"
                                                class="loc-icon-btn"
                                                title="Edit room"
                                            >
                                                <i class="fas fa-pen"></i>
                                            </a>

                                            <form
                                                method="POST"
                                                action="{{ route('locations.rooms.destroy', [$building, $room]) }}"
                                                onsubmit="return confirm('Delete this room? This cannot be undone.');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="loc-icon-btn loc-icon-danger" title="Delete room">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif
    </main>
</div>
@endsection
