@php($editing = $editing ?? false)
<form class="da-form" method="POST" action="{{ $action }}">
    @csrf
    @if($editing) @method('PUT') @endif
    @if($errors->any())
        <div class="da-alert da-alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif
    <label>Department
        <input type="text" name="department" value="{{ old('department', $asset->department ?? $department ?? '') }}"
            @readonly(auth()->user()->hasRole('coordinator') && filled(auth()->user()->department))
            required maxlength="150">
    </label>
    <label>Property name
        <input type="text" name="item_name" value="{{ old('item_name', $asset->item_name ?? '') }}" required maxlength="150">
        <span class="da-muted">Enter the university asset name; assets are registered here, not selected from found or lost posts.</span>
    </label>
    <label>Category
        <select name="category" required>
            <option value="">Select a category</option>
            @foreach($categories as $value => $label)
                <option value="{{ $value }}" @selected(old('category', $asset->category ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>Asset tag <span class="da-muted">(optional)</span>
        <input type="text" name="asset_tag" value="{{ old('asset_tag', $asset->asset_tag ?? '') }}" maxlength="100">
    </label>
    <label>Location <span class="da-muted">(optional)</span>
        <input type="text" name="location" value="{{ old('location', $asset->location ?? '') }}" maxlength="255">
    </label>
    <label>Description <span class="da-muted">(optional)</span>
        <textarea name="description" maxlength="2000">{{ old('description', $asset->description ?? '') }}</textarea>
    </label>
    @if($editing)
        <label>Status
            <select name="status" required>
                @foreach(\App\Models\DepartmentAsset::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $asset->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="da-actions">
        <button class="da-btn da-btn-primary" type="submit">{{ $editing ? 'Save Changes' : 'Register Property' }}</button>
        <a class="da-btn da-btn-outline" href="{{ route('department-assets.index') }}">Cancel</a>
    </div>
</form>
