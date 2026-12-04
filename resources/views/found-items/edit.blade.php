@extends('layouts.app')

@section('title', 'Edit Found Item - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/found-items.css') }}">
@endpush

@section('content')
<div class="fi-shell">
    @include('found-items.partials.navbar')

    <main class="fi-main" style="max-width: 860px;">
        <div class="fi-header-row">
            <div class="fi-title-block">
                <h1>Edit Found Item</h1>
                <p>Update condition, location, status, or linked lost report for <strong>{{ $item->item_name }}</strong>.</p>
            </div>
            <a href="{{ route('found-items.show', $item) }}" class="fi-btn fi-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Item
            </a>
        </div>

        @if ($errors->any())
            <div class="fi-alert fi-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Please correct the highlighted fields below.</span>
            </div>
        @endif

        <div class="fi-panel">
            <form method="POST" action="{{ route('found-items.update', $item) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('found-items.partials.form', [
                    'item' => $item,
                    'categories' => $categories,
                    'conditions' => $conditions,
                    'locations' => $locations,
                    'statuses' => $statuses,
                    'lostReports' => $lostReports,
                ])

                <div class="fi-form-footer">
                    <a href="{{ route('found-items.show', $item) }}" class="fi-btn fi-btn-outline">Cancel</a>
                    <button type="submit" class="fi-btn fi-btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
