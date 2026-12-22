<?php

namespace App\Http\Controllers;

use App\Models\SweepItem;
use App\Models\RoomSweep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoomSweepController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = RoomSweep::query()->withCount([
            'foundItems',
            'foundItems as in_class_count' => fn ($items) => $items->where('status', SweepItem::STATUS_IN_CLASS),
        ]);

        if (! $user->hasRole('admin')) {
            $query->forCoordinator($user->id);
        }

        $filters = $request->only(['search', 'inventory']);
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($sweeps) use ($term) {
                $sweeps->where('class_name', 'like', "%{$term}%")
                    ->orWhere('room_name', 'like', "%{$term}%");
            });
        }
        if (($filters['inventory'] ?? '') === SweepItem::STATUS_IN_CLASS) {
            $query->whereHas('foundItems', fn ($items) => $items->inClass());
        } elseif (($filters['inventory'] ?? '') === SweepItem::STATUS_TRANSFERRED) {
            $query->whereHas('foundItems', fn ($items) => $items->where('status', SweepItem::STATUS_TRANSFERRED));
        }

        $sweeps = $query->latest('swept_at')->paginate(10)->withQueryString();

        return view('sweeps.index', compact('sweeps', 'filters'));
    }

    public function create(): View
    {
        return view('sweeps.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        $sweep = DB::transaction(function () use ($request, $validated) {
            $sweep = RoomSweep::create([
                'coordinator_id' => $request->user()->id,
                'class_name' => $validated['class_name'],
                'room_name' => $validated['room_name'],
                'swept_at' => $validated['swept_at'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncFoundItems($sweep, $validated['found_items']);

            return $sweep;
        });

        return redirect()->route('sweeps.edit', $sweep)
            ->with('status_message', 'Room sweep and class inventory recorded.');
    }

    public function show(Request $request, RoomSweep $sweep): View
    {
        $this->authorizeSweep($request, $sweep);
        $sweep->load('foundItems');

        return view('sweeps.show', compact('sweep'));
    }

    public function edit(Request $request, RoomSweep $sweep): View
    {
        $this->authorizeSweep($request, $sweep);
        $sweep->load('foundItems');

        return view('sweeps.edit', compact('sweep'));
    }

    public function update(Request $request, RoomSweep $sweep): RedirectResponse
    {
        $this->authorizeSweep($request, $sweep);
        $validated = $this->validatedData($request, $sweep);

        DB::transaction(function () use ($sweep, $validated) {
            $sweep->update([
                'class_name' => $validated['class_name'],
                'room_name' => $validated['room_name'],
                'swept_at' => $validated['swept_at'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncFoundItems($sweep, $validated['found_items']);
        });

        return redirect()->route('sweeps.edit', $sweep)
            ->with('status_message', 'Room sweep updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?RoomSweep $sweep = null): array
    {
        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:150'],
            'room_name' => ['required', 'string', 'max:150'],
            'swept_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'found_items' => ['required', 'array', 'min:1'],
            'found_items.*.id' => ['nullable', 'integer', 'exists:sweep_items,id'],
            'found_items.*.item_name' => ['required', 'string', 'max:150'],
            'found_items.*.category' => ['nullable', 'string', 'max:80'],
            'found_items.*.description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($sweep) {
            $submittedIds = collect($validated['found_items'])->pluck('id')->filter()->map(fn ($id) => (int) $id);
            $sweepItemIds = $sweep->foundItems()->pluck('id');
            if ($submittedIds->diff($sweepItemIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'found_items' => 'Only items still held in class can be updated.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncFoundItems(RoomSweep $sweep, array $items): void
    {
        $mutableItems = $sweep->foundItems()->inClass()->get()->keyBy('id');
        $keptIds = [];

        foreach ($items as $itemData) {
            $item = isset($itemData['id']) ? $mutableItems->get((int) $itemData['id']) : null;
            if (isset($itemData['id']) && ! $item) {
                continue;
            }
            $attributes = [
                'item_name' => $itemData['item_name'],
                'category' => $itemData['category'] ?? null,
                'description' => $itemData['description'] ?? null,
            ];

            if ($item) {
                $item->update($attributes);
                $keptIds[] = $item->id;
            } else {
                $sweep->foundItems()->create($attributes);
            }
        }

        $mutableItems->except($keptIds)->each->delete();
    }

    private function authorizeSweep(Request $request, RoomSweep $sweep): void
    {
        abort_unless(
            $request->user()->hasRole('admin')
                || ($request->user()->hasRole('coordinator') && $sweep->coordinator_id === $request->user()->id),
            403
        );
    }
}
