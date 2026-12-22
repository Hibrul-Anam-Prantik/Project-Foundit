@php
    $isEdit = isset($pledge);
@endphp

@if (! $isEdit)
    <div class="bp-field">
        <label for="lost_report_id">Select Your Lost Item Report <span style="color:#dc2626;">*</span></label>
        <select id="lost_report_id" name="lost_report_id" required>
            <option value="">Choose an active lost report</option>
            @foreach ($lostReports as $report)
                <option
                    value="{{ $report->id }}"
                    @selected((string) old('lost_report_id', $preselectedReportId ?? '') === (string) $report->id)
                >
                    #{{ $report->id }} — {{ $report->item_name }} ({{ $report->location }}, {{ $report->lost_date ? \Illuminate\Support\Carbon::parse($report->lost_date)->format('M d, Y') : 'N/A' }})
                </option>
            @endforeach
        </select>
        @error('lost_report_id')
            <div class="bp-field-error">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="bp-field">
    <label for="amount">Reward Pledge Amount (BDT) <span style="color:#dc2626;">*</span></label>
    <input
        type="number"
        id="amount"
        name="amount"
        step="10"
        min="50"
        max="100000"
        value="{{ old('amount', isset($pledge) ? (float) $pledge->amount : '500') }}"
        required
    >
    <div class="bp-field-hint">Pledge only — FoundIT does not process online payments. Rewards are settled in person upon verified handover.</div>
    @error('amount')
        <div class="bp-field-error">{{ $message }}</div>
    @enderror
</div>

@if ($isEdit)
    <div class="bp-field">
        <label for="status">Pledge Status <span style="color:#dc2626;">*</span></label>
        <select id="status" name="status" required>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $pledge->status) === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="bp-field-error">{{ $message }}</div>
        @enderror
    </div>
@endif

<div class="bp-field">
    <label for="message">Note to Finder (Optional)</label>
    <textarea
        id="message"
        name="message"
        rows="3"
        placeholder="e.g., Contains important thesis notes on USB drive — happy to offer this reward upon return at Campus Security desk."
        maxlength="500"
    >{{ old('message', $pledge->message ?? '') }}</textarea>
    @error('message')
        <div class="bp-field-error">{{ $message }}</div>
    @enderror
</div>
