{{-- Shared by create and edit so the field markup and errors live in one place. --}}
@php($editing = isset($notice))

<div class="nt-form-grid">
    <div class="nt-field">
        <label for="title">Title <span class="nt-required">*</span></label>
        <input
            type="text"
            id="title"
            name="title"
            maxlength="150"
            required
            value="{{ old('title', $editing ? $notice->title : '') }}"
            placeholder="e.g., Water outage in Main Campus today"
        >
        @error('title')
            <div class="nt-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="nt-field">
        <label for="body">Notice Text <span class="nt-required">*</span></label>
        <textarea
            id="body"
            name="body"
            rows="7"
            maxlength="2000"
            required
            placeholder="Write the full announcement here..."
        >{{ old('body', $editing ? $notice->body : '') }}</textarea>
        @error('body')
            <div class="nt-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="nt-field">
        <label class="nt-checkbox">
            <input
                type="checkbox"
                name="is_pinned"
                value="1"
                @checked(old('is_pinned', $editing ? $notice->is_pinned : false))
            >
            <span>Pin this notice to the top of the board</span>
        </label>
        <div class="nt-field-hint">Pinned notices stay above normal notices until they are unpinned.</div>
    </div>
</div>
