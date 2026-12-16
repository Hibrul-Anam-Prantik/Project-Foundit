@php
    $editing = $editing ?? false;
    $items = old('found_items', $editing
        ? $sweep->foundItems->map(fn ($item) => [
            'id' => $item->id,
            'item_name' => $item->item_name,
            'category' => $item->category,
            'description' => $item->description,
            'status' => $item->status,
        ])->all()
        : [['item_name' => '', 'category' => '', 'description' => '', 'status' => 'in_class']]);
@endphp
<form class="tm-form" method="POST" action="{{ $action }}">
    @csrf
    @if($editing) @method('PUT') @endif
    @if($errors->any())<div class="tm-alert tm-alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <label>Class / Section<input name="class_name" value="{{ old('class_name', $sweep->class_name ?? '') }}" required maxlength="150"></label>
    <label>Room<input name="room_name" value="{{ old('room_name', $sweep->room_name ?? '') }}" required maxlength="150"></label>
    <label>Sweep date and time<input type="datetime-local" name="swept_at" value="{{ old('swept_at', isset($sweep) ? $sweep->swept_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}" required max="{{ now()->format('Y-m-d\TH:i') }}"></label>
    <label>Notes<textarea name="notes" maxlength="2000">{{ old('notes', $sweep->notes ?? '') }}</textarea></label>
    <fieldset>
        <legend>Items left in class inventory</legend>
        @foreach($items as $index => $item)
            <div class="tm-form sweep-item-row" style="margin:.75rem 0">
                @if(!empty($item['id']))<input type="hidden" name="found_items[{{ $index }}][id]" value="{{ $item['id'] }}">@endif
                @if(($item['status'] ?? 'in_class') === 'transferred')
                    <p><strong>{{ $item['item_name'] }}</strong> · {{ $item['category'] ?: 'Uncategorized' }} — Transferred to security</p>
                    <input type="hidden" name="found_items[{{ $index }}][item_name]" value="{{ $item['item_name'] }}">
                    <input type="hidden" name="found_items[{{ $index }}][category]" value="{{ $item['category'] }}">
                    <input type="hidden" name="found_items[{{ $index }}][description]" value="{{ $item['description'] }}">
                @else
                    <label>Item name<input name="found_items[{{ $index }}][item_name]" value="{{ $item['item_name'] ?? '' }}" required maxlength="150"></label>
                    <label>Category<input name="found_items[{{ $index }}][category]" value="{{ $item['category'] ?? '' }}" maxlength="80"></label>
                    <label>Description<textarea name="found_items[{{ $index }}][description]" maxlength="1000">{{ $item['description'] ?? '' }}</textarea></label>
                    <button class="tm-btn tm-btn-outline remove-sweep-item" type="button">Remove item</button>
                @endif
            </div>
        @endforeach
        <template id="sweep-item-template">
            <div class="tm-form sweep-item-row" style="margin:.75rem 0">
                <label>Item name<input name="found_items[__INDEX__][item_name]" required maxlength="150"></label>
                <label>Category<input name="found_items[__INDEX__][category]" maxlength="80"></label>
                <label>Description<textarea name="found_items[__INDEX__][description]" maxlength="1000"></textarea></label>
                <button class="tm-btn tm-btn-outline remove-sweep-item" type="button">Remove item</button>
            </div>
        </template>
        <button class="tm-btn tm-btn-outline" id="add-sweep-item" type="button">Add another item</button>
    </fieldset>
    <div class="tm-actions"><button class="tm-btn tm-btn-primary" type="submit">{{ $editing ? 'Save Sweep' : 'Save Room Sweep' }}</button><a class="tm-btn tm-btn-outline" href="{{ route('sweeps.index') }}">Cancel</a></div>
</form>
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fieldset = document.querySelector('.tm-form fieldset');
        const template = document.getElementById('sweep-item-template');
        const addButton = document.getElementById('add-sweep-item');
        let nextIndex = fieldset.querySelectorAll('.sweep-item-row').length;

        addButton.addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace('__INDEX__', nextIndex);
            });
            nextIndex += 1;
            fieldset.insertBefore(row, template);
        });

        fieldset.addEventListener('click', (event) => {
            if (event.target.matches('.remove-sweep-item')) {
                event.target.closest('.sweep-item-row').remove();
            }
        });
    });
</script>
@endpush
