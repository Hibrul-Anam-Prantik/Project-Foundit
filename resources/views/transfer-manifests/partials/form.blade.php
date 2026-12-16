@php($editing = isset($manifest))
<form class="tm-form" method="POST" action="{{ $editing ? route('transfer-manifests.update', $manifest) : route('transfer-manifests.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    @if($errors->any())
        <div class="tm-alert tm-alert-error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif
    <label>Class / Coordinator Group
        <input type="text" name="class_name" value="{{ old('class_name', $manifest->class_name ?? '') }}" required maxlength="150">
    </label>
    <label>Security Desk
        <input type="text" name="security_desk" value="{{ old('security_desk', $manifest->security_desk ?? 'Main Security Desk') }}" maxlength="150">
    </label>
    <label>Notes
        <textarea name="notes" maxlength="2000">{{ old('notes', $manifest->notes ?? '') }}</textarea>
    </label>
    <fieldset>
        <legend>Class inventory</legend>
        @forelse($foundItems as $item)
            <label class="tm-check">
                <input type="checkbox" name="found_item_ids[]" value="{{ $item->id }}"
                    @checked(in_array((string) $item->id, array_map('strval', old('found_item_ids', $editing ? $manifest->items->pluck('found_item_id')->filter()->all() : [])), true))>
                {{ $item->item_name }} — {{ $item->roomSweep->class_name }}, {{ $item->roomSweep->room_name }}
            </label>
        @empty
            <p>No items are currently available in class inventory.</p>
        @endforelse
    </fieldset>
    <fieldset>
        <legend>Student lost reports</legend>
        @foreach($lostItems as $item)
            <label class="tm-check">
                <input type="checkbox" name="item_ids[]" value="{{ $item->id }}"
                    @checked(in_array((string) $item->id, array_map('strval', old('item_ids', $editing ? $manifest->items->pluck('lost_report_id')->filter()->all() : [])), true))>
                {{ $item->item_name }} - {{ $item->location }}
            </label>
        @endforeach
    </fieldset>
    <div class="tm-actions">
        <button type="submit" name="send" value="0" class="tm-btn tm-btn-outline">Save Draft</button>
        <button type="submit" name="send" value="1" class="tm-btn tm-btn-primary">Submit to Security</button>
        <a href="{{ route('transfer-manifests.index') }}" class="tm-btn tm-btn-outline">Cancel</a>
    </div>
</form>
