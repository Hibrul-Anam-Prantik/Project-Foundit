{{-- Shared by the "add room" form and the room edit page. --}}
@php($editingRoom = $editingRoom ?? false)

<div class="loc-form-row">
    <div class="loc-field">
        <label for="floor">Floor <span class="loc-required">*</span></label>
        <input
            type="number"
            id="floor"
            name="floor"
            min="0"
            max="50"
            required
            value="{{ old('floor', $editingRoom ? $room->floor : '') }}"
            placeholder="e.g., 2"
        >
        <div class="loc-field-hint">Use 0 for the ground floor.</div>
        @error('floor')
            <div class="loc-field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="loc-field">
        <label for="room_number">Room Number / Name <span class="loc-required">*</span></label>
        <input
            type="text"
            id="room_number"
            name="room_number"
            maxlength="50"
            required
            value="{{ old('room_number', $editingRoom ? $room->room_number : '') }}"
            placeholder="e.g., 08A-10C or ASG-12L"
        >
        <div class="loc-field-hint">Use the official room code, or a name for shared spaces like Main Cafeteria.</div>
        @error('room_number')
            <div class="loc-field-error">{{ $message }}</div>
        @enderror
    </div>
</div>
