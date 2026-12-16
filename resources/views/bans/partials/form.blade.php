@php($editing = $editing ?? false)
<form class="bn-form" method="POST" action="{{ $action }}">
    @csrf
    @if($editing) @method('PUT') @endif
    @if($errors->any())<div class="bn-alert bn-alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <label>User to ban
        <select name="user_id" required>
            <option value="">Select a user</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $ban->user_id ?? '') === (string) $user->id)>
                    {{ $user->name }} ({{ $user->email }}) — {{ ucfirst($user->role) }}
                </option>
            @endforeach
        </select>
    </label>
    <label>Reason
        <textarea name="reason" required minlength="5" maxlength="2000">{{ old('reason', $ban->reason ?? '') }}</textarea>
    </label>
    <label>Duration
        @php($currentDuration = $editing && $ban->duration_days === null ? 'permanent' : (string) ($editing ? $ban->duration_days : 7))
        <select name="duration" required>
            @foreach(\App\Models\BanRecord::DURATIONS as $value => $label)
                <option value="{{ $value }}" @selected((string) old('duration', $currentDuration) === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <small>Updating a ban restarts its duration from now.</small>
    </label>
    <div class="bn-actions">
        <button class="bn-btn bn-btn-primary" type="submit">{{ $editing ? 'Save Changes' : 'Create Ban' }}</button>
        <a class="bn-btn bn-btn-outline" href="{{ route('bans.index') }}">Cancel</a>
    </div>
</form>
