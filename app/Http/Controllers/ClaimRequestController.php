<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClaimRequest\StoreClaimRequest;
use App\Http\Requests\ClaimRequest\UpdateClaimRequest;
use App\Models\ClaimRequest;
use App\Models\FoundItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * R17: Claim Request Controller.
 *
 * Manages student ownership claims (submit, view status, update evidence, cancel)
 * and security staff verification workflow (review queue, approve, reject).
 */
class ClaimRequestController extends Controller
{
    /**
     * Display either the student's own claims or security staff's review queue.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ClaimRequest::class);

        $user = $request->user();
        $isSecurity = $user->role === 'security';
        $filters = $request->only(['search', 'status']);

        $baseQuery = ClaimRequest::query()
            ->with(['foundItem', 'claimant', 'reviewer']);

        if (! $isSecurity) {
            $baseQuery->forClaimant((int) $user->id);
        }

        $claims = (clone $baseQuery)
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $countsQuery = ClaimRequest::query();
        if (! $isSecurity) {
            $countsQuery->forClaimant((int) $user->id);
        }

        $statusTotals = $countsQuery
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'total' => (int) $statusTotals->sum(),
            ClaimRequest::STATUS_PENDING => (int) ($statusTotals[ClaimRequest::STATUS_PENDING] ?? 0),
            ClaimRequest::STATUS_APPROVED => (int) ($statusTotals[ClaimRequest::STATUS_APPROVED] ?? 0),
            ClaimRequest::STATUS_REJECTED => (int) ($statusTotals[ClaimRequest::STATUS_REJECTED] ?? 0),
            ClaimRequest::STATUS_CANCELLED => (int) ($statusTotals[ClaimRequest::STATUS_CANCELLED] ?? 0),
        ];

        return view('claims.index', [
            'claims' => $claims,
            'counts' => $counts,
            'statuses' => ClaimRequest::STATUSES,
            'filters' => $filters,
            'isSecurity' => $isSecurity,
        ]);
    }

    /**
     * Show the form for submitting a new claim against an available found item.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', ClaimRequest::class);

        $selectedItem = null;
        if ($request->filled('found_item_id')) {
            $selectedItem = FoundItem::findOrFail((int) $request->query('found_item_id'));

            if (! $selectedItem->isAvailableForClaim()) {
                return redirect()
                    ->route('found-items.show', $selectedItem)
                    ->with('error_message', 'This item is no longer available for claim.');
            }
        }

        $availableItems = FoundItem::query()
            ->available()
            ->orderByDesc('found_date')
            ->get();

        return view('claims.create', [
            'selectedItem' => $selectedItem,
            'availableItems' => $availableItems,
        ]);
    }

    /**
     * Store a newly submitted student claim request.
     */
    public function store(StoreClaimRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId = (int) $request->user()->id;

        $foundItem = FoundItem::findOrFail((int) $validated['found_item_id']);

        if (! $foundItem->isAvailableForClaim()) {
            return back()
                ->withInput()
                ->withErrors(['found_item_id' => 'This found item is no longer available for claim.']);
        }

        $duplicatePending = ClaimRequest::query()
            ->where('found_item_id', $foundItem->id)
            ->where('claimant_id', $userId)
            ->where('status', ClaimRequest::STATUS_PENDING)
            ->exists();

        if ($duplicatePending) {
            return back()
                ->withInput()
                ->withErrors(['found_item_id' => 'You already have a pending claim for this item.']);
        }

        $proofFilePath = $this->syncProofFile($request->file('proof_file'));

        $claim = ClaimRequest::create([
            'found_item_id' => $foundItem->id,
            'claimant_id' => $userId,
            'proof_description' => $validated['proof_description'],
            'proof_file_path' => $proofFilePath,
            'status' => ClaimRequest::STATUS_PENDING,
        ]);

        return redirect()
            ->route('claims.show', $claim)
            ->with('status_message', 'Claim submitted! Campus security will review your proof of ownership.');
    }

    /**
     * Display claim details, proof of ownership, and review status.
     */
    public function show(ClaimRequest $claim): View
    {
        $this->authorize('view', $claim);

        $claim->load(['foundItem.reporter', 'claimant', 'reviewer']);

        return view('claims.show', [
            'claim' => $claim,
        ]);
    }

    /**
     * Show the form for updating evidence on a pending claim.
     */
    public function edit(ClaimRequest $claim): View
    {
        $this->authorize('update', $claim);

        $claim->load('foundItem');

        return view('claims.edit', [
            'claim' => $claim,
        ]);
    }

    /**
     * Update proof description or attachment on a pending claim.
     */
    public function update(UpdateClaimRequest $request, ClaimRequest $claim): RedirectResponse
    {
        $validated = $request->validated();

        $proofFilePath = $this->syncProofFile(
            $request->file('proof_file'),
            $claim->proof_file_path,
            (bool) ($validated['remove_proof_file'] ?? false)
        );

        $claim->update([
            'proof_description' => $validated['proof_description'],
            'proof_file_path' => $proofFilePath,
        ]);

        return redirect()
            ->route('claims.show', $claim)
            ->with('status_message', 'Claim evidence updated successfully.');
    }

    /**
     * Allow a student to cancel their own pending claim.
     */
    public function cancel(ClaimRequest $claim): RedirectResponse
    {
        $this->authorize('cancel', $claim);

        $claim->update([
            'status' => ClaimRequest::STATUS_CANCELLED,
        ]);

        return redirect()
            ->route('claims.show', $claim)
            ->with('status_message', 'Your claim request has been cancelled.');
    }

    /**
     * Security staff approves a pending claim inside an atomic transaction.
     *
     * Marks the claim approved, transitions the FoundItem to 'claimed',
     * and auto-rejects competing pending claims on the same item.
     */
    public function approve(Request $request, ClaimRequest $claim): RedirectResponse
    {
        $this->authorize('review', $claim);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $outcome = DB::transaction(function () use ($request, $claim, $validated): array {
            $lockedClaim = ClaimRequest::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedClaim->isPending()) {
                return ['ok' => false, 'message' => 'Only pending claims can be approved.'];
            }

            $lockedItem = FoundItem::query()
                ->whereKey($lockedClaim->found_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedItem->isAvailableForClaim()) {
                return ['ok' => false, 'message' => 'This found item has already been claimed or resolved.'];
            }

            $now = now();
            $staffId = (int) $request->user()->id;

            $lockedClaim->update([
                'status' => ClaimRequest::STATUS_APPROVED,
                'reviewed_by' => $staffId,
                'reviewed_at' => $now,
                'review_notes' => $validated['review_notes'] ?? 'Ownership verified by campus security.',
            ]);

            $lockedItem->markClaimed();

            // Auto-reject competing pending claims for the same found item
            ClaimRequest::query()
                ->where('found_item_id', $lockedItem->id)
                ->where('id', '!=', $lockedClaim->id)
                ->where('status', ClaimRequest::STATUS_PENDING)
                ->lockForUpdate()->get()->each->update([
                    'status' => ClaimRequest::STATUS_REJECTED,
                    'reviewed_by' => $staffId,
                    'reviewed_at' => $now,
                    'review_notes' => 'Another claim for this item was approved.',
                ]);

            return ['ok' => true, 'message' => 'Claim approved and found item marked as Claimed.'];
        });

        $flashKey = $outcome['ok'] ? 'status_message' : 'error_message';

        return redirect()
            ->route('claims.show', $claim)
            ->with($flashKey, $outcome['message']);
    }

    /**
     * Security staff rejects a pending claim with mandatory review notes.
     */
    public function reject(Request $request, ClaimRequest $claim): RedirectResponse
    {
        $this->authorize('review', $claim);

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $outcome = DB::transaction(function () use ($request, $claim, $validated): array {
            $lockedClaim = ClaimRequest::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedClaim->isPending()) {
                return ['ok' => false, 'message' => 'Only pending claims can be rejected.'];
            }

            $lockedClaim->update([
                'status' => ClaimRequest::STATUS_REJECTED,
                'reviewed_by' => (int) $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'],
            ]);

            return ['ok' => true, 'message' => 'Claim rejected with review feedback.'];
        });

        $flashKey = $outcome['ok'] ? 'status_message' : 'error_message';

        return redirect()
            ->route('claims.show', $claim)
            ->with($flashKey, $outcome['message']);
    }

    private function syncProofFile(
        ?UploadedFile $newFile,
        ?string $existingPath = null,
        bool $removeExisting = false
    ): ?string {
        if ($newFile !== null) {
            $this->deleteFileIfPresent($existingPath);

            return $newFile->store('claim-proofs', 'public');
        }

        if ($removeExisting) {
            $this->deleteFileIfPresent($existingPath);

            return null;
        }

        return $existingPath;
    }

    private function deleteFileIfPresent(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
