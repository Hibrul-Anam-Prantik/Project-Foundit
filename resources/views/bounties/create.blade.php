@extends('layouts.app')

@section('title', 'Pledge Reward - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bounties.css') }}">
@endpush

@section('content')
<div class="bp-shell">
    @include('bounties.partials.navbar')

    <main class="bp-main" style="max-width: 780px;">
        <div class="bp-header-row">
            <div class="bp-title-block">
                <h1>Pledge a Reward</h1>
                <p>Attach a reward pledge to one of your active lost item reports.</p>
            </div>
            <a href="{{ route('bounties.index') }}" class="bp-btn bp-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Bounty Board
            </a>
        </div>

        <div class="bp-alert bp-alert-info">
            <i class="fas fa-info-circle"></i>
            <span>Bounties are <strong>pledges only</strong> — no online payment or card details are collected.</span>
        </div>

        @if ($errors->any())
            <div class="bp-alert bp-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if ($lostReports->isEmpty())
            <div class="bp-empty">
                <i class="fas fa-search"></i>
                <h3>No active lost reports found</h3>
                <p style="margin-bottom:1rem;">You need an active (Searching or Matched) lost report before pledging a reward.</p>
                @if (\Illuminate\Support\Facades\Route::has('lost-reports.create'))
                    <a href="{{ route('lost-reports.create') }}" class="bp-btn bp-btn-primary">Report Lost Item</a>
                @endif
            </div>
        @else
            <div class="bp-panel">
                <form method="POST" action="{{ route('bounties.store') }}">
                    @csrf

                    @include('bounties.partials.form', [
                        'lostReports' => $lostReports,
                        'preselectedReportId' => $preselectedReportId,
                    ])

                    <div class="bp-form-footer">
                        <a href="{{ route('bounties.index') }}" class="bp-btn bp-btn-outline">Cancel</a>
                        <button type="submit" class="bp-btn bp-btn-warning">
                            <i class="fas fa-award"></i> Post Bounty Pledge
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>
</div>
@endsection
