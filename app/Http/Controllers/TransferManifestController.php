<?php

namespace App\Http\Controllers;

use App\Models\LostReport;
use App\Models\TransferManifest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransferManifestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = TransferManifest::query()->with(['coordinator', 'securityStaff', 'items']);

        if ($user->hasRole('coordinator')) {
            $query->where('coordinator_id', $user->id);
        }

        $filters = $request->only(['search', 'status']);
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($q) use ($term) {
                $q->where('manifest_number', 'like', "%{$term}%")
                    ->orWhere('class_name', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['status']) && array_key_exists($filters['status'], TransferManifest::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        $manifests = $query->latest()->paginate(10)->withQueryString();
        $counts = [
            'total' => $manifests->total(),
            'draft' => TransferManifest::where('status', 'draft')->when($user->hasRole('coordinator'), fn ($q) => $q->where('coordinator_id', $user->id))->count(),
            'in_transit' => TransferManifest::whereIn('status', ['submitted', 'received'])->when($user->hasRole('coordinator'), fn ($q) => $q->where('coordinator_id', $user->id))->count(),
            'confirmed' => TransferManifest::where('status', 'confirmed')->when($user->hasRole('coordinator'), fn ($q) => $q->where('coordinator_id', $user->id))->count(),
        ];

        return view('transfer-manifests.index', compact('manifests', 'counts', 'filters'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);

        return view('transfer-manifests.create', [
            'items' => LostReport::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);
        $validated = $this->validatedData($request);

        $manifest = DB::transaction(function () use ($request, $validated) {
            $manifest = TransferManifest::create([
                'manifest_number' => $this->generateManifestNumber(),
                'coordinator_id' => $request->user()->id,
                'class_name' => $validated['class_name'],
                'security_desk' => $validated['security_desk'] ?? 'Main Security Desk',
                'notes' => $validated['notes'] ?? null,
                'status' => $request->boolean('send') ? TransferManifest::STATUS_SUBMITTED : TransferManifest::STATUS_DRAFT,
                'submitted_at' => $request->boolean('send') ? now() : null,
            ]);

            $this->syncItems($manifest, $validated['item_ids']);
            return $manifest;
        });

        return redirect()->route('transfer-manifests.show', $manifest)
            ->with('status_message', $manifest->status === TransferManifest::STATUS_SUBMITTED
                ? 'Manifest created and submitted to the security desk.'
                : 'Transfer manifest saved as a draft.');
    }

    public function show(TransferManifest $transferManifest): View
    {
        $this->authorizeView($transferManifest);
        $transferManifest->load(['coordinator', 'securityStaff', 'items.lostReport']);
        return view('transfer-manifests.show', ['manifest' => $transferManifest]);
    }

    public function edit(Request $request, TransferManifest $transferManifest): View
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);
        $this->authorizeOwner($request, $transferManifest);

        $transferManifest->load('items');
        return view('transfer-manifests.edit', [
            'manifest' => $transferManifest,
            'items' => LostReport::query()->latest()->get(),
        ]);
    }

    public function update(Request $request, TransferManifest $transferManifest): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);
        $this->authorizeOwner($request, $transferManifest);

        $validated = $this->validatedData($request);
        DB::transaction(function () use ($request, $validated, $transferManifest) {
            $wasConfirmed = $transferManifest->status === TransferManifest::STATUS_CONFIRMED;
            $transferManifest->update([
                'class_name' => $validated['class_name'],
                'security_desk' => $validated['security_desk'] ?? 'Main Security Desk',
                'notes' => $validated['notes'] ?? null,
            ]);
            $this->syncItems($transferManifest, $validated['item_ids']);

            if ($wasConfirmed) {
                $transferManifest->update([
                    'status' => TransferManifest::STATUS_DRAFT,
                    'security_staff_id' => null,
                    'submitted_at' => null,
                    'received_at' => null,
                    'custody_confirmed_at' => null,
                ]);
            }

            if ($request->boolean('send') && $transferManifest->status === TransferManifest::STATUS_DRAFT) {
                $transferManifest->update([
                    'status' => TransferManifest::STATUS_SUBMITTED,
                    'submitted_at' => now(),
                ]);
            }
        });

        return redirect()->route('transfer-manifests.show', $transferManifest)
            ->with('status_message', 'Transfer manifest updated.');
    }

    public function destroy(Request $request, TransferManifest $transferManifest): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);
        $this->authorizeOwner($request, $transferManifest);

        $transferManifest->delete();
        return redirect()->route('transfer-manifests.index')
            ->with('status_message', 'Transfer manifest deleted.');
    }

    public function submit(Request $request, TransferManifest $transferManifest): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coordinator', 'admin'), 403);
        $this->authorizeOwner($request, $transferManifest);
        abort_if($transferManifest->status === TransferManifest::STATUS_CONFIRMED, 403);

        $transferManifest->update([
            'status' => TransferManifest::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);
        return back()->with('status_message', 'Manifest submitted to the security desk.');
    }

    public function receive(Request $request, TransferManifest $transferManifest): RedirectResponse
    {
        abort_unless($request->user()->hasRole('security', 'admin'), 403);
        abort_if($transferManifest->status === TransferManifest::STATUS_CONFIRMED, 403);

        $transferManifest->update([
            'security_staff_id' => $request->user()->id,
            'status' => TransferManifest::STATUS_RECEIVED,
            'received_at' => now(),
        ]);
        return back()->with('status_message', 'Manifest received by security. Confirm custody to complete the transfer.');
    }

    public function confirmCustody(Request $request, TransferManifest $transferManifest): RedirectResponse
    {
        abort_unless($request->user()->hasRole('security', 'admin'), 403);

        $transferManifest->update([
            'security_staff_id' => $request->user()->id,
            'status' => TransferManifest::STATUS_CONFIRMED,
            'received_at' => $transferManifest->received_at ?? now(),
            'custody_confirmed_at' => now(),
        ]);

        return back()->with('status_message', 'Custody confirmed. The transfer is complete.');
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:150'],
            'security_desk' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', Rule::exists('lost_reports', 'id')],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', Rule::exists('lost_reports', 'id')],
            'lost_report_ids' => ['nullable', 'array'],
            'lost_report_ids.*' => ['integer', Rule::exists('lost_reports', 'id')],
        ]);

        $ids = $validated['item_ids'] ?? $validated['items'] ?? $validated['lost_report_ids'] ?? [];
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) === 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'item_ids' => 'Select at least one item for this transfer manifest.',
            ]);
        }
        $validated['item_ids'] = $ids;
        return $validated;
    }

    private function syncItems(TransferManifest $manifest, array $itemIds): void
    {
        $manifest->items()->delete();
        foreach (LostReport::whereIn('id', $itemIds)->get() as $item) {
            $manifest->items()->create([
                'lost_report_id' => $item->id,
                'item_name' => $item->item_name,
                'category' => $item->category,
                'quantity' => 1,
            ]);
        }
    }

    private function authorizeOwner(Request $request, TransferManifest $manifest): void
    {
        if (! $request->user()->hasRole('admin') && $manifest->coordinator_id !== $request->user()->id) {
            abort(403);
        }
    }

    private function authorizeView(TransferManifest $manifest): void
    {
        $user = auth()->user();
        if ($user->hasRole('coordinator') && $manifest->coordinator_id !== $user->id) {
            abort(403);
        }
    }

    private function generateManifestNumber(): string
    {
        do {
            $number = 'TM-' . now()->format('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (TransferManifest::where('manifest_number', $number)->exists());
        return $number;
    }
}
