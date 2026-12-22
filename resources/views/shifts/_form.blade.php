{{-- Shared by the add and edit pages so the fields and errors live in one place. --}}
@php($editing = isset($shift))
@php($isAdmin = auth()->user()->hasRole('admin'))

@if ($errors->any())
    <div class="sh-alert sh-alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $editing ? route('shifts.update', $shift) : route('shifts.store') }}"
      class="sh-form">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="sh-field">
        <label for="shift_date">Shift Date</label>
        <input id="shift_date" name="shift_date" type="date" required
               value="{{ old('shift_date', $editing ? $shift->shift_date->format('Y-m-d') : '') }}">
        @error('shift_date')
            <p class="sh-field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="sh-form-row">
        <div class="sh-field">
            <label for="start_time">Start Time</label>
            <input id="start_time" name="start_time" type="time" required
                   value="{{ old('start_time', $editing ? $shift->start_time : '') }}">
            @error('start_time')
                <p class="sh-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sh-field">
            <label for="end_time">End Time</label>
            <input id="end_time" name="end_time" type="time" required
                   value="{{ old('end_time', $editing ? $shift->end_time : '') }}">
            @error('end_time')
                <p class="sh-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if ($isAdmin)
        <div class="sh-field">
            <label for="coordinator_id">Coordinator</label>
            <select id="coordinator_id" name="coordinator_id" required>
                @foreach ($coordinators as $coordinator)
                    @php($coordinatorLabel = 'ID '.$coordinator->id.' - '.($coordinator->department ?: '—'))
                    <option value="{{ $coordinator->id }}"
                            data-label="{{ $coordinatorLabel }}"
                        {{ (string) old('coordinator_id', $editing ? $shift->coordinator_id : '') === (string) $coordinator->id ? 'selected' : '' }}>
                        {{ $coordinatorLabel }}
                    </option>
                @endforeach
            </select>
            @error('coordinator_id')
                <p class="sh-field-error">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="sh-form-actions">
        <button type="submit" class="sh-btn sh-btn-primary">
            {{ $editing ? 'Save Changes' : 'Add Shift' }}
        </button>
        <a href="{{ route('shifts.index') }}" class="sh-btn sh-btn-outline">Cancel</a>
    </div>
</form>

{{-- Admins pick a coordinator and see each option's Available/Busy status.
     Coordinators never get the selector; their shift is always saved for
     themselves by the controller. --}}
@if ($isAdmin)
<script>
(function () {
    var dateInput = document.getElementById('shift_date');
    var startInput = document.getElementById('start_time');
    var endInput = document.getElementById('end_time');
    var select = document.getElementById('coordinator_id');
    var ignoreId = @json($editing ? $shift->id : null);
    var availabilityUrl = @json(route('shifts.availability'));

    function resetOptions() {
        Array.prototype.forEach.call(select.options, function (option) {
            option.textContent = option.dataset.label;
            option.disabled = false;
        });
    }

    function refresh() {
        resetOptions();

        var date = dateInput.value;
        var start = startInput.value;
        var end = endInput.value;

        // Wait until date, start and end are filled and the times make sense.
        if (!date || !start || !end || end <= start) {
            return;
        }

        var params = new URLSearchParams({
            shift_date: date,
            start_time: start,
            end_time: end
        });

        // When editing, the shift being edited must not block its coordinator.
        if (ignoreId) {
            params.append('ignore', ignoreId);
        }

        fetch(availabilityUrl + '?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                var busy = data.busy || [];

                Array.prototype.forEach.call(select.options, function (option) {
                    var isBusy = busy.indexOf(Number(option.value)) !== -1;
                    option.textContent = option.dataset.label + (isBusy ? ' — Busy' : ' — Available');
                    option.disabled = isBusy;
                });

                // If the selected coordinator just became Busy, pick the first free one.
                if (select.selectedOptions.length && select.selectedOptions[0].disabled) {
                    var firstFree = Array.prototype.find.call(select.options, function (option) {
                        return !option.disabled;
                    });

                    if (firstFree) {
                        firstFree.selected = true;
                    } else {
                        select.selectedIndex = -1;
                    }
                }
            })
            .catch(function () {
                resetOptions();
            });
    }

    [dateInput, startInput, endInput].forEach(function (input) {
        input.addEventListener('change', refresh);
    });

    // Also runs on page load, so the Edit form shows correct statuses at once.
    refresh();
})();
</script>
@endif
