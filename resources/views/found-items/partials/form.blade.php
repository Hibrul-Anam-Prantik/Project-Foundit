@php
    $isEdit = isset($item);
@endphp

<div class="fi-form-grid">
    <div class="fi-field">
        <label for="item_name">Item Name <span style="color:#dc2626;">*</span></label>
        <input
            type="text"
            id="item_name"
            name="item_name"
            value="{{ old('item_name', $item->item_name ?? '') }}"
            placeholder="e.g., Silver Casio Watch"
            required
            maxlength="150"
        >
        @error('item_name')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="fi-field">
        <label for="category">Category <span style="color:#dc2626;">*</span></label>
        <select id="category" name="category" required>
            <option value="">Select a category</option>
            @foreach ($categories as $slug => $label)
                <option value="{{ $slug }}" @selected(old('category', $item->category ?? '') === $slug)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('category')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="fi-field">
        <label for="item_condition">Item Condition <span style="color:#dc2626;">*</span></label>
        <select id="item_condition" name="item_condition" required>
            @foreach ($conditions as $key => $label)
                <option value="{{ $key }}" @selected(old('item_condition', $item->item_condition ?? 'good') === $key)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('item_condition')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="fi-field">
        <label for="found_date">Date Found <span style="color:#dc2626;">*</span></label>
        <input
            type="date"
            id="found_date"
            name="found_date"
            max="{{ now()->toDateString() }}"
            value="{{ old('found_date', isset($item) ? $item->found_date->toDateString() : now()->toDateString()) }}"
            required
        >
        @error('found_date')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="fi-field fi-field-full">
        <label for="location">Location Found <span style="color:#dc2626;">*</span></label>
        <input
            type="text"
            id="location"
            name="location"
            list="campus-locations"
            value="{{ old('location', $item->location ?? '') }}"
            placeholder="e.g., Library Level 3 Study Desk or UB6 Lobby"
            required
            maxlength="255"
        >
        <datalist id="campus-locations">
            @foreach ($locations as $loc)
                <option value="{{ $loc }}"></option>
            @endforeach
        </datalist>
        @error('location')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    @if ($lostReports->isNotEmpty())
        <div class="fi-field fi-field-full">
            <label for="lost_report_id">Link to Matching Lost Report (Optional)</label>
            <select id="lost_report_id" name="lost_report_id">
                <option value="">— No linked lost report —</option>
                @foreach ($lostReports as $lr)
                    <option value="{{ $lr->id }}" @selected((string) old('lost_report_id', $item->lost_report_id ?? '') === (string) $lr->id)>
                        #{{ $lr->id }} — {{ $lr->item_name }} ({{ $lr->location }}, {{ $lr->lost_date }})
                    </option>
                @endforeach
            </select>
            <div class="fi-field-hint">Optionally link this found item to an open lost report.</div>
            @error('lost_report_id')
                <div class="fi-field-error">{{ $message }}</div>
            @enderror
        </div>
    @endif

    @if ($isEdit)
        <div class="fi-field fi-field-full">
            <label for="status">Item Status <span style="color:#dc2626;">*</span></label>
            <select id="status" name="status" required>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $item->status) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <div class="fi-field-error">{{ $message }}</div>
            @enderror
        </div>
    @endif

    <div class="fi-field fi-field-full">
        <label for="description">Description <span style="color:#dc2626;">*</span></label>
        <textarea
            id="description"
            name="description"
            rows="4"
            placeholder="Describe general appearance without revealing private serial numbers..."
            required
        >{{ old('description', $item->description ?? '') }}</textarea>
        @error('description')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="fi-field fi-field-full">
        <label for="photo">Item Photo (Optional)</label>
        <input
            type="file"
            id="photo"
            name="photo"
            accept="image/jpeg,image/png,image/webp"
            onchange="previewFoundItemPhoto(event)"
        >
        <div class="fi-field-hint">Accepted formats: JPG, PNG, WEBP (max 4 MB).</div>
        @error('photo')
            <div class="fi-field-error">{{ $message }}</div>
        @enderror

        @if ($isEdit && $item->photo_url)
            <div class="fi-photo-preview">
                <img src="{{ $item->photo_url }}" alt="Current photo of {{ $item->item_name }}">
            </div>
            <label style="display:inline-flex; align-items:center; gap:0.45rem; margin-top:0.5rem; font-weight:500;">
                <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))>
                Remove current photo
            </label>
        @endif

        <div class="fi-photo-preview" id="fi-new-photo-preview" style="display:none;">
            <img id="fi-new-photo-img" src="" alt="Selected photo preview">
        </div>
    </div>
</div>

@push('scripts')
<script>
    function previewFoundItemPhoto(event) {
        const file = event.target.files && event.target.files[0];
        const previewBox = document.getElementById('fi-new-photo-preview');
        const previewImg = document.getElementById('fi-new-photo-img');

        if (!file) {
            previewBox.style.display = 'none';
            previewImg.src = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.src = e.target.result;
            previewBox.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
</script>
@endpush
