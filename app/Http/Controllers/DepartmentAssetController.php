<?php

namespace App\Http\Controllers;

use App\Models\DepartmentAsset;
use App\Models\DepartmentAssetMatch;
use App\Models\LostReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentAssetController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = DepartmentAsset::query()->with('registeredBy');

        if (! $user->hasRole('admin')) {
            $query->forDepartment((string) $user->department);
        }

        $filters = $request->only(['search', 'status']);
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($subQuery) use ($term) {
                $subQuery->where('item_name', 'like', "%{$term}%")
                    ->orWhere('asset_tag', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['status']) && array_key_exists($filters['status'], DepartmentAsset::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        $assets = $query->latest()->paginate(10)->withQueryString();
        $matchQuery = DepartmentAssetMatch::query()
            ->with(['asset', 'foundPost'])
            ->whereNull('read_at')
            ->whereHas('asset', function ($assetQuery) use ($user) {
                if (! $user->hasRole('admin')) {
                    $assetQuery->where('department', $user->department);
                }
            });

        return view('department-assets.index', [
            'assets' => $assets,
            'matches' => $matchQuery->latest()->paginate(5, ['*'], 'alerts_page'),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('department-assets.create', [
            'categories' => LostReport::availableCategories(),
            'department' => $request->user()->department,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $user = $request->user();
        $department = $user->hasRole('admin') || ! $user->department
            ? $validated['department']
            : $user->department;

        if (! $department) {
            throw ValidationException::withMessages([
                'department' => 'Select your department to register department property.',
            ]);
        }

        if ($user->hasRole('coordinator') && ! $user->department) {
            $user->update(['department' => $department]);
        }

        $asset = DepartmentAsset::create([
            'registered_by_id' => $user->id,
            'department' => $department,
            ...$this->assetFields($validated),
            'status' => DepartmentAsset::STATUS_REGISTERED,
        ]);

        return redirect()->route('department-assets.show', $asset)
            ->with('status_message', 'University property registered.');
    }

    public function show(Request $request, DepartmentAsset $departmentAsset): View
    {
        $this->authorizeDepartment($request, $departmentAsset);
        $departmentAsset->load([
            'registeredBy',
            'matches' => fn ($query) => $query->with('foundPost')->latest(),
        ]);

        return view('department-assets.show', ['asset' => $departmentAsset]);
    }

    public function edit(Request $request, DepartmentAsset $departmentAsset): View
    {
        $this->authorizeDepartment($request, $departmentAsset);

        return view('department-assets.edit', [
            'asset' => $departmentAsset,
            'categories' => LostReport::availableCategories(),
        ]);
    }

    public function update(Request $request, DepartmentAsset $departmentAsset): RedirectResponse
    {
        $this->authorizeDepartment($request, $departmentAsset);
        $validated = $this->validatedData($request, $departmentAsset);
        $department = $request->user()->hasRole('admin')
            ? $validated['department']
            : $departmentAsset->department;

        $departmentAsset->update([
            'department' => $department,
            ...$this->assetFields($validated),
            'status' => $validated['status'],
        ]);

        return redirect()->route('department-assets.show', $departmentAsset)
            ->with('status_message', 'Department property updated.');
    }

    public function flagMissing(Request $request, DepartmentAsset $departmentAsset): RedirectResponse
    {
        $this->authorizeDepartment($request, $departmentAsset);
        $departmentAsset->update(['status' => DepartmentAsset::STATUS_MISSING]);

        return back()->with('status_message', 'Property flagged as missing. Matching found posts will alert this department.');
    }

    public function acknowledgeMatch(Request $request, DepartmentAssetMatch $match): RedirectResponse
    {
        $this->authorizeDepartment($request, $match->asset);
        $match->update(['read_at' => now()]);

        return back()->with('status_message', 'Department alert marked as reviewed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?DepartmentAsset $asset = null): array
    {
        $user = $request->user();
        $departmentRequired = $user->hasRole('admin') || ! $user->department;

        $validCategories = array_keys(LostReport::availableCategories());

        $rules = [
            'department' => [$departmentRequired ? 'required' : 'nullable', 'string', 'max:150'],
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80', Rule::in($validCategories)],
            'asset_tag' => ['nullable', 'string', 'max:100', Rule::unique('department_assets', 'asset_tag')->ignore($asset)],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
        ];
        if ($asset) {
            $rules['status'] = ['required', Rule::in(array_keys(DepartmentAsset::STATUSES))];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function assetFields(array $validated): array
    {
        return [
            'item_name' => $validated['item_name'],
            'category' => $validated['category'],
            'asset_tag' => $validated['asset_tag'] ?? null,
            'description' => $validated['description'] ?? null,
            'location' => $validated['location'] ?? null,
        ];
    }

    private function authorizeDepartment(Request $request, DepartmentAsset $asset): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || (
            $user->hasRole('coordinator') && $user->department === $asset->department
        ), 403);
    }
}
