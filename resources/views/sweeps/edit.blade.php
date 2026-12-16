@extends('layouts.app')
@section('title', 'Update Room Sweep - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><main class="tm-main tm-narrow">
    @include('partials.navbar')
    @if(session('status_message'))<div class="tm-alert">{{ session('status_message') }}</div>@endif
    <h1>Update Room Sweep</h1>
    @include('sweeps.partials.form', ['action' => route('sweeps.update', $sweep), 'sweep' => $sweep, 'editing' => true])
</main></div>
@endsection
