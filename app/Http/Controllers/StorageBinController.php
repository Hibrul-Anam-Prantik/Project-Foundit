<?php

namespace App\Http\Controllers;

use App\Models\BinItem;
use App\Models\StorageBin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * R11: Physical Inventory Bins.
 *
 * Security staff keep track of the bins at the security desk.
 * Each bin has a capacity, and its items are stored as rows in `bin_items`.
 * Only security staff (and admins) may change anything; that is enforced by
 * the `role:security,admin` middleware in routes/modules/r11_bins.php.
 */
class StorageBinController extends Controller
{
    /**
     * Show every bin with how full it currently is.
     */
    public function index(): View
    {
        // withCount('items') adds an items_count number to each bin without
        // running one extra query per row.
        $bins = StorageBin::query()
            ->withCount('items')
            ->orderBy('code')
            ->get();

        $counts = [
            'bins' => $bins->count(),
            'capacity' => $bins->sum('capacity'),
            'items' => $bins->sum('items_count'),
            // A bin counts as full when its item count has reached capacity.
            'full' => $bins->filter(
                fn (StorageBin $bin) => $bin->items_count >= $bin->capacity
            )->count(),
        ];

        return view('bins.index', compact('bins', 'counts'));
    }

    /**
     * Show the form for adding a new bin.
     */
    public function create(): View
    {
        return view('bins.create');
    }

    /**
     * Save a new bin.
     */
    public function store(Request $request): RedirectResponse
    {
        StorageBin::create($this->validatedBin($request));

        return redirect()
            ->route('bins.index')
            ->with('status_message', 'Storage bin added.');
    }

    /**
     * Show one bin, the items inside it, and the form to add an item.
     */
    public function show(StorageBin $bin): View
    {
        // Newest item first, so the most recent intake is easy to find.
        $bin->load(['items' => fn ($query) => $query->latest()]);

        return view('bins.show', compact('bin'));
    }

    /**
     * Show the form for editing a bin's code, capacity, or note.
     */
    public function edit(StorageBin $bin): View
    {
        return view('bins.edit', compact('bin'));
    }

    /**
     * Save changes to a bin.
     */
    public function update(Request $request, StorageBin $bin): RedirectResponse
    {
        $validated = $this->validatedBin($request, $bin);

        // The capacity can never go below what is already stored, otherwise
        // the bin would instantly be over-allocated.
        $stored = $bin->usedSpace();

        if ($validated['capacity'] < $stored) {
            return back()
                ->withErrors([
                    'capacity' => "This bin already holds {$stored} item(s), so the capacity cannot be lower than {$stored}.",
                ])
                ->withInput();
        }

        $bin->update($validated);

        return redirect()
            ->route('bins.show', $bin)
            ->with('status_message', 'Storage bin updated.');
    }

    /**
     * Delete a bin. Its items are deleted with it by the database cascade.
     */
    public function destroy(StorageBin $bin): RedirectResponse
    {
        $bin->delete();

        return redirect()
            ->route('bins.index')
            ->with('status_message', 'Storage bin deleted.');
    }

    /**
     * Put a found item into a bin, unless the bin is already full.
     */
    public function storeItem(Request $request, StorageBin $bin): RedirectResponse
    {
        if ($bin->isFull()) {
            return back()
                ->withErrors([
                    'item_name' => 'This bin is full. Remove an item or raise its capacity first.',
                ])
                ->withInput();
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Creating through the relationship fills storage_bin_id for us.
        $bin->items()->create($validated);

        return redirect()
            ->route('bins.show', $bin)
            ->with('status_message', 'Item added to '.$bin->code.'.');
    }

    /**
     * Remove one item from a bin (for example when the owner claims it).
     */
    public function destroyItem(StorageBin $bin, BinItem $item): RedirectResponse
    {
        // Stop an item from being removed through a different bin's URL.
        abort_unless((int) $item->storage_bin_id === (int) $bin->id, 404);

        $item->delete();

        return redirect()
            ->route('bins.show', $bin)
            ->with('status_message', 'Item removed from '.$bin->code.'.');
    }

    /**
     * Shared validation for adding and editing a bin.
     *
     * @return array<string, mixed>
     */
    private function validatedBin(Request $request, ?StorageBin $bin = null): array
    {
        $codeRule = Rule::unique('storage_bins', 'code');

        // When editing, the bin's own code must not count as a duplicate.
        if ($bin) {
            $codeRule->ignore($bin->id);
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:30', $codeRule],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
