@extends('layouts.app')
@section('title', 'Create Transfer Manifest - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><div class="tm-main tm-narrow">
    <h1>Create Transfer Manifest</h1>
    @include('transfer-manifests.partials.form')
</div></div>
@endsection
