@extends('layouts.app')

@section('title', $bin->code . ' - Storage Bin - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bins.css') }}">
@endpush

@section('content')
@php
    // $bin->items was loaded in the controller, so count() runs in memory.
    $used = $bin->items->count();
    $free = max(0, $bin->capacity - $used);
    $percent = $bin->capacity > 0 ? min(100, (int) round($used / $bin->capacity * 100)) : 0;
@endphp

<div class="bin-shell">
    @include('partials.navbar')

    <main class="bin-main">
        <a href="{{ route('bins.index') }}" class="bin-back">
            <i class="fas fa-arrow-left"></i> Back to Storage Bins
        </a>

        <div class="bin-header-row">
            <div class="bin-title-block">
                <h1>
                    <span class="bin-code">{{ $bin->code }}</span>
                    @if ($used >= $bin->capacity)
                        <span class="bin-badge">Full</span>
                    @endif
                </h1>
                @if ($bin->note)
                    <p>{{ $bin->note }}</p>
                @endif
            </div>

            <a href="{{ route('bins.edit', $bin) }}" class="bin-btn bin-btn-outline">
                <i class="fas fa-pen"></i> Edit Bin
            </a>
        </div>

        @if (session('status_message'))
            <div class="bin-alert bin-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <section class="bin-stats-grid" aria-label="Bin occupancy">
            <div class="bin-stat-card">
                <div class="bin-stat-label">Capacity</div>
                <div class="bin-stat-value">{{ $bin->capacity }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Items Stored</div>
                <div class="bin-stat-value">{{ $used }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Free Slots</div>
                <div class="bin-stat-value">{{ $free }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Occupancy</div>
                <div class="bin-stat-value">{{ $percent }}%</div>
            </div>
        </section>

        <div class="bin-card">
            <div class="bin-card-head">
                <h2>Items in this Bin</h2>
            </div>

            @if ($used >= $bin->capacity)
                {{-- The bin is full, so hide the form and explain what to do. --}}
                <div class="bin-full-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>This bin is full. Remove an item or raise the capacity before adding another.</span>
                </div>
            @else
                <div class="bin-intake">
                    <h3>Add an Item</h3>

                    @if ($errors->any())
                        <div class="bin-alert bin-alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('bins.items.store', $bin) }}">
                        @csrf
                        <div class="bin-intake-row">
                            <div class="bin-field">
                                <label for="item_name">Item</label>
                                <input id="item_name" name="item_name" type="text" maxlength="150" required
                                       value="{{ old('item_name') }}">
                            </div>

                            <div class="bin-field">
                                <label for="item_note">Note</label>
                                <input id="item_note" name="note" type="text" maxlength="255"
                                       value="{{ old('note') }}">
                            </div>

                            <div class="bin-field">
                                <label>&nbsp;</label>
                                <button type="submit" class="bin-btn bin-btn-primary">
                                    <i class="fas fa-plus"></i> Add Item
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif

            @if ($bin->items->isEmpty())
                <div class="bin-empty">
                    <i class="fas fa-box-open"></i>
                    <p>Nothing stored in this bin yet.</p>
                </div>
            @else
                <div class="bin-table-wrap">
                    <table class="bin-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Note</th>
                                <th>Stored On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bin->items as $item)
                                <tr>
                                    <td>{{ $item->item_name }}</td>
                                    <td class="bin-note">{{ $item->note ?: '—' }}</td>
                                    <td>{{ $item->created_at->format('d M Y') }}</td>
                                    <td>
                                        <form method="POST"
                                              action="{{ route('bins.items.destroy', [$bin, $item]) }}"
                                              onsubmit="return confirm('Remove “{{ $item->item_name }}” from this bin?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bin-btn bin-btn-sm bin-btn-danger">
                                                <i class="fas fa-trash"></i> Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </main>
</div>
@endsection
