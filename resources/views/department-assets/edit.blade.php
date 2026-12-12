@extends('layouts.app')
@section('title', 'Update Department Property - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main da-narrow">
        <h1>Update University Property</h1>
        @include('department-assets.partials.form', ['action' => route('department-assets.update', $asset), 'editing' => true])
    </main>
</div>
@endsection
