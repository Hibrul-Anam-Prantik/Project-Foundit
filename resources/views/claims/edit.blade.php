@extends('layouts.app')

@section('title', 'Update Claim Evidence - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/claims.css') }}">
@endpush

@section('content')
<div class="cl-shell">
    @include('claims.partials.navbar')

    <main class="cl-main" style="max-width: 820px;">
        <div class="cl-header-row">
            <div class="cl-title-block">
                <h1>Update Claim Evidence</h1>
                <p>Claim #{{ $claim->id }} for <strong>{{ $claim->foundItem->item_name }}</strong></p>
            </div>
            <a href="{{ route('claims.show', $claim) }}" class="cl-btn cl-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Claim
            </a>
        </div>

        @if ($errors->any())
            <div class="cl-alert cl-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="cl-panel">
            <form method="POST" action="{{ route('claims.update', $claim) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('claims.partials.form', ['claim' => $claim])

                <div class="cl-form-footer">
                    <a href="{{ route('claims.show', $claim) }}" class="cl-btn cl-btn-outline">Cancel</a>
                    <button type="submit" class="cl-btn cl-btn-primary">
                        <i class="fas fa-save"></i> Update Evidence
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
