@php
    $isEdit = isset($claim);
@endphp

@if (! $isEdit)
    <div class="cl-field">
        <label for="found_item_id">Select Found Item <span style="color:#dc2626;">*</span></label>
        <select id="found_item_id" name="found_item_id" required>
            <option value="">Choose an available found item</option>
            @foreach ($availableItems as $item)
                <option
                    value="{{ $item->id }}"
                    @selected((string) old('found_item_id', $selectedItem?->id ?? '') === (string) $item->id)
                >
                    #{{ $item->id }} — {{ $item->item_name }} ({{ $item->location }}, Found {{ $item->found_date->format('M d, Y') }})
                </option>
            @endforeach
        </select>
        @error('found_item_id')
            <div class="cl-field-error">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="cl-field">
    <label for="proof_description">Proof of Ownership <span style="color:#dc2626;">*</span></label>
    <textarea
        id="proof_description"
        name="proof_description"
        rows="5"
        placeholder="Provide specific details only the owner would know (e.g., serial number, lockscreen wallpaper, engraved initials, contents inside)..."
        required
    >{{ old('proof_description', $claim->proof_description ?? '') }}</textarea>
    <div class="cl-field-hint">Minimum 15 characters. Campus security will use this to verify ownership.</div>
    @error('proof_description')
        <div class="cl-field-error">{{ $message }}</div>
    @enderror
</div>

<div class="cl-field">
    <label for="proof_file">Supporting Proof Attachment (Optional)</label>
    <input
        type="file"
        id="proof_file"
        name="proof_file"
        accept="image/jpeg,image/png,image/webp,application/pdf"
    >
    <div class="cl-field-hint">Upload a purchase receipt, warranty card, or photo of you with the item (JPG, PNG, WEBP, PDF; max 4 MB).</div>
    @error('proof_file')
        <div class="cl-field-error">{{ $message }}</div>
    @enderror

    @if ($isEdit && $claim->proof_file_url)
        <div style="margin-top:0.75rem;">
            <a href="{{ $claim->proof_file_url }}" target="_blank" rel="noopener" class="cl-btn cl-btn-outline cl-btn-sm">
                <i class="fas fa-paperclip"></i> View Current Attachment
            </a>
            <label style="display:inline-flex; align-items:center; gap:0.45rem; margin-left:0.75rem; font-weight:500;">
                <input type="checkbox" name="remove_proof_file" value="1" @checked(old('remove_proof_file'))>
                Remove current attachment
            </label>
        </div>
    @endif
</div>
