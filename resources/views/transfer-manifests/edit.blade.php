@extends('layouts.app')
@section('title', 'Edit Transfer Manifest - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><div class="tm-main tm-narrow">
    <h1>Edit {{ $manifest->manifest_number }}</h1>
    @include('transfer-manifests.partials.form', ['manifest' => $manifest])
</div></div>
@endsection
