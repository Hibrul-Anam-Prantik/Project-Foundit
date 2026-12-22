<?php

namespace App\Http\Controllers;

use App\Http\Requests\FoundItem\StoreFoundItemRequest;
use App\Http\Requests\FoundItem\UpdateFoundItemRequest;
use App\Models\ClaimRequest;
use App\Models\FoundItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * R6: Found Item Controller.
 *
 * Allows Students and Security Staff to register, browse, update, and delete
 * found item records, defaulting status to 'available' ("available for claim")
 * and optionally linking to matching LostReport records (R1).
 */
class FoundItemController extends Controller
{
    /**
     * Display found items with search, category, condition, status, and "mine" filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FoundItem::class);

        $user = $request->user();
        $filters = $request->only(['search', 'status', 'category', 'condition', 'mine']);
        $filters['user_id'] = $user->id;

        $items = FoundItem::query()
            ->with('reporter')
            ->filter($filters)
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $statusTotals = FoundItem::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'total' => (int) $statusTotals->sum(),
            FoundItem::STATUS_AVAILABLE => (int) ($statusTotals[FoundItem::STATUS_AVAILABLE] ?? 0),
            FoundItem::STATUS_CLAIMED => (int) ($statusTotals[FoundItem::STATUS_CLAIMED] ?? 0),
            FoundItem::STATUS_HANDED_OVER => (int) ($statusTotals[FoundItem::STATUS_HANDED_OVER] ?? 0),
        ];

        return view('found-items.index', [
            'items' => $items,
            'counts' => $counts,
            'categories' => FoundItem::availableCategories(),
            'conditions' => FoundItem::CONDITIONS,
            'statuses' => FoundItem::MANAGEABLE_STATUSES,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for registering a new found item.
     */
    public function create(): View
    {
        $this->authorize('create', FoundItem::class);

        return view('found-items.create', [
            'categories' => FoundItem::availableCategories(),
            'conditions' => FoundItem::CONDITIONS,
            'locations' => FoundItem::availableLocations(),
            'lostReports' => FoundItem::linkableLostReports(),
        ]);
    }

    /**
     * Store a newly registered found item in MySQL (status = 'available').
     */
    public function store(StoreFoundItemRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $photoPath = $this->syncPhoto($request->file('photo'));

        $item = FoundItem::create([
            'reporter_id' => $request->user()->id,
            'item_name' => $validated['item_name'],
            'category' => $validated['category'],
            'item_condition' => $validated['item_condition'],
            'description' => $validated['description'],
            'found_date' => $validated['found_date'],
            'location' => $validated['location'],
            'lost_report_id' => $validated['lost_report_id'] ?? null,
            'photo_path' => $photoPath,
            'status' => FoundItem::STATUS_AVAILABLE,
        ]);

        return redirect()
            ->route('found-items.show', $item)
            ->with('status_message', 'Found item registered and marked Available for Claim.');
    }

    /**
     * Display a specific found item record and student claim eligibility.
     */
    public function show(Request $request, FoundItem $foundItem): View
    {
        $this->authorize('view', $foundItem);

        $foundItem->load(['reporter', 'lostReport']);

        $existingPendingClaim = null;
        if ($request->user()->role === 'student') {
            $existingPendingClaim = ClaimRequest::query()
                ->where('found_item_id', $foundItem->id)
                ->where('claimant_id', $request->user()->id)
                ->where('status', ClaimRequest::STATUS_PENDING)
                ->first();
        }

        return view('found-items.show', [
            'item' => $foundItem,
            'existingPendingClaim' => $existingPendingClaim,
        ]);
    }

    /**
     * Show the form for editing an existing found item.
     */
    public function edit(FoundItem $foundItem): View
    {
        $this->authorize('update', $foundItem);

        return view('found-items.edit', [
            'item' => $foundItem,
            'categories' => FoundItem::availableCategories(),
            'conditions' => FoundItem::CONDITIONS,
            'locations' => FoundItem::availableLocations(),
            'statuses' => FoundItem::MANAGEABLE_STATUSES,
            'lostReports' => FoundItem::linkableLostReports(),
        ]);
    }

    /**
     * Update an existing found item in MySQL.
     */
    public function update(UpdateFoundItemRequest $request, FoundItem $foundItem): RedirectResponse
    {
        $validated = $request->validated();

        $photoPath = $this->syncPhoto(
            $request->file('photo'),
            $foundItem->photo_path,
            (bool) ($validated['remove_photo'] ?? false)
        );

        $foundItem->update([
            'item_name' => $validated['item_name'],
            'category' => $validated['category'],
            'item_condition' => $validated['item_condition'],
            'description' => $validated['description'],
            'found_date' => $validated['found_date'],
            'location' => $validated['location'],
            'status' => $validated['status'],
            'lost_report_id' => $validated['lost_report_id'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return redirect()
            ->route('found-items.show', $foundItem)
            ->with('status_message', 'Found item record updated successfully.');
    }

    /**
     * Delete a found item record and its stored photo.
     */
    public function destroy(FoundItem $foundItem): RedirectResponse
    {
        $this->authorize('delete', $foundItem);

        $this->deletePhotoIfPresent($foundItem->photo_path);
        $foundItem->delete();

        return redirect()
            ->route('found-items.index')
            ->with('status_message', 'Found item record deleted.');
    }

    private function syncPhoto(
        ?UploadedFile $newPhoto,
        ?string $existingPath = null,
        bool $removeExisting = false
    ): ?string {
        if ($newPhoto !== null) {
            $this->deletePhotoIfPresent($existingPath);

            return $newPhoto->store('found-items', 'public');
        }

        if ($removeExisting) {
            $this->deletePhotoIfPresent($existingPath);

            return null;
        }

        return $existingPath;
    }

    private function deletePhotoIfPresent(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
