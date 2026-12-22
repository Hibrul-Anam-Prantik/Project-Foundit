@extends('layouts.app')

@section('title', 'Claim #' . $claim->id . ' - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/claims.css') }}">
@endpush

@section('content')
<div class="cl-shell">
    @include('claims.partials.navbar')

    <main class="cl-main" style="max-width: 1050px;">
        <div class="cl-header-row">
            <div class="cl-title-block">
                <h1>Claim #{{ $claim->id }} &mdash; {{ $claim->foundItem->item_name }}</h1>
                <p>Submitted {{ $claim->created_at->diffForHumans() }} by {{ $claim->claimant->name }}</p>
            </div>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a href="{{ route('claims.index') }}" class="cl-btn cl-btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Claims
                </a>
                @can('update', $claim)
                    <a href="{{ route('claims.edit', $claim) }}" class="cl-btn cl-btn-primary">
                        <i class="fas fa-edit"></i> Update Evidence
                    </a>
                @endcan
                @can('cancel', $claim)
                    <form
                        method="POST"
                        action="{{ route('claims.cancel', $claim) }}"
                        onsubmit="return confirm('Cancel this claim request?');"
                    >
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="cl-btn cl-btn-danger">
                            <i class="fas fa-times-circle"></i> Cancel Claim
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @if (session('status_message'))
            <div class="cl-alert cl-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if (session('error_message'))
            <div class="cl-alert cl-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ session('error_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="cl-alert cl-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="cl-panel">
            <div class="cl-detail-grid">
                <div>
                    <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:1rem;">
                        <span class="cl-badge {{ $claim->statusBadgeClass() }}">
                            {{ $claim->statusLabel() }}
                        </span>
                    </div>

                    <h2 style="font-size:1.15rem; margin-bottom:0.4rem; color:#111827;">Submitted Proof of Ownership</h2>
                    <p style="color:#374151; line-height:1.6; white-space:pre-line;">{{ $claim->proof_description }}</p>

                    @if ($claim->proof_file_url)
                        <div style="margin-top:1rem;">
                            @if ($claim->isProofImage())
                                <img
                                    src="{{ $claim->proof_file_url }}"
                                    alt="Proof attachment"
                                    style="max-width:100%; max-height:280px; border-radius:8px; border:1px solid #e5e7eb;"
                                >
                            @else
                                <a href="{{ $claim->proof_file_url }}" target="_blank" rel="noopener" class="cl-btn cl-btn-outline cl-btn-sm">
                                    <i class="fas fa-file-pdf"></i> Open Supporting Proof Document
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="cl-meta-list">
                        <div class="cl-meta-item">
                            <span>Claimant</span>
                            <strong>{{ $claim->claimant->name }} ({{ $claim->claimant->student_id ?? $claim->claimant->email }})</strong>
                        </div>
                        <div class="cl-meta-item">
                            <span>Reviewed By</span>
                            <strong>{{ $claim->reviewer?->name ?? 'Pending Review' }}</strong>
                        </div>
                        <div class="cl-meta-item">
                            <span>Reviewed At</span>
                            <strong>{{ $claim->reviewed_at ? $claim->reviewed_at->format('M d, Y h:i A') : '—' }}</strong>
                        </div>
                        <div class="cl-meta-item">
                            <span>Found Item Status</span>
                            <strong>{{ $claim->foundItem->statusLabel() }}</strong>
                        </div>
                    </div>

                    @if ($claim->review_notes)
                        <div style="padding:0.9rem 1rem; background:#f3f4f6; border-radius:8px;">
                            <strong style="font-size:0.85rem; text-transform:uppercase; color:#4b5563;">Security Review Notes</strong>
                            <p style="margin-top:0.3rem; color:#111827;">{{ $claim->review_notes }}</p>
                        </div>
                    @endif
                </div>

                <div>
                    <div style="background:#f9fafb; border-radius:10px; padding:1.25rem; border:1px solid #e5e7eb;">
                        <h3 style="font-size:1.05rem; margin-bottom:0.75rem; color:#111827;">Found Item Summary</h3>
                        @if ($claim->foundItem->photo_url)
                            <img
                                src="{{ $claim->foundItem->photo_url }}"
                                alt="{{ $claim->foundItem->item_name }}"
                                style="width:100%; height:180px; object-fit:cover; border-radius:8px; margin-bottom:0.85rem;"
                            >
                        @endif
                        <p style="font-weight:700; color:#111827; margin-bottom:0.35rem;">{{ $claim->foundItem->item_name }}</p>
                        <p style="font-size:0.9rem; color:#4b5563; margin-bottom:0.5rem;">{{ $claim->foundItem->description }}</p>
                        <p style="font-size:0.85rem; color:#6b7280;">
                            <i class="fas fa-map-marker-alt"></i> {{ $claim->foundItem->location }}<br>
                            <i class="fas fa-calendar-alt"></i> Found {{ $claim->foundItem->found_date->format('M d, Y') }}
                        </p>
                        <div style="margin-top:0.85rem;">
                            <a href="{{ route('found-items.show', $claim->foundItem) }}" class="cl-btn cl-btn-outline cl-btn-sm">
                                View Found Item
                            </a>
                        </div>
                    </div>

                    @can('review', $claim)
                        @if ($claim->isPending())
                            <div class="cl-review-box">
                                <h3 style="font-size:1.05rem; margin-bottom:0.75rem; color:#111827;">
                                    Security Verification Decision
                                </h3>

                                <form method="POST" action="{{ route('claims.approve', $claim) }}" style="margin-bottom:1rem;">
                                    @csrf
                                    @method('PATCH')
                                    <div class="cl-field" style="margin-bottom:0.65rem;">
                                        <label for="approve_notes">Approval Notes (Optional)</label>
                                        <textarea id="approve_notes" name="review_notes" rows="2" placeholder="Optional handover or desk pickup note..."></textarea>
                                    </div>
                                    <button type="submit" class="cl-btn cl-btn-success" style="width:100%; justify-content:center;">
                                        <i class="fas fa-check-circle"></i> Approve Claim
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('claims.reject', $claim) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="cl-field" style="margin-bottom:0.65rem;">
                                        <label for="reject_notes">Rejection Reason <span style="color:#dc2626;">*</span></label>
                                        <textarea id="reject_notes" name="review_notes" rows="2" placeholder="Explain why the ownership proof was insufficient..." required></textarea>
                                    </div>
                                    <button type="submit" class="cl-btn cl-btn-danger" style="width:100%; justify-content:center;">
                                        <i class="fas fa-ban"></i> Reject Claim
                                    </button>
                                </form>
                            </div>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
