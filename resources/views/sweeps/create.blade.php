@extends('layouts.app')
@section('title', 'Log Room Sweep - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><main class="tm-main tm-narrow">
    @include('partials.navbar')
    <h1>Log Room Sweep</h1>
    @include('sweeps.partials.form', ['action' => route('sweeps.store')])
</main></div>
@endsection
