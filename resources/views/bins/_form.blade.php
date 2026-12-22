{{-- Shared by the add and edit pages so the fields and error display live in one place. --}}
@php($editing = isset($bin))

@if ($errors->any())
    <div class="bin-alert bin-alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $editing ? route('bins.update', $bin) : route('bins.store') }}"
      class="bin-form">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="bin-field">
        <label for="code">Bin Code</label>
        <input id="code" name="code" type="text" maxlength="30" required
               placeholder="e.g. BIN-01"
               value="{{ old('code', $editing ? $bin->code : '') }}">
        @error('code')
            <p class="bin-field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="bin-field">
        <label for="capacity">Capacity</label>
        <input id="capacity" name="capacity" type="number" min="1" max="500" required
               value="{{ old('capacity', $editing ? $bin->capacity : 10) }}">
        <span class="bin-field-hint">Max capacity 500</span>
        @error('capacity')
            <p class="bin-field-error">{{ $message }}</p>
        @enderror

        @if ($editing)
            <span class="bin-field-hint">
                This bin currently holds {{ $bin->usedSpace() }} item(s), so the capacity cannot go below that.
            </span>
        @endif
    </div>

    <div class="bin-field">
        <label for="note">Note</label>
        <input id="note" name="note" type="text" maxlength="255"
               value="{{ old('note', $editing ? $bin->note : '') }}">
        @error('note')
            <p class="bin-field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="bin-form-actions">
        <button type="submit" class="bin-btn bin-btn-primary">
            {{ $editing ? 'Save Changes' : 'Add Bin' }}
        </button>
        <a href="{{ $editing ? route('bins.show', $bin) : route('bins.index') }}" class="bin-btn bin-btn-outline">
            Cancel
        </a>
    </div>
</form>
