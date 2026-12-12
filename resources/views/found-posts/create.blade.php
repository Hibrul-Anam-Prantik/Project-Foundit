@extends('layouts.app')
@section('title', 'Post Found Item - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main da-narrow">
        <h1>Post a Found Item</h1>
        <form class="da-form" method="POST" action="{{ route('found-posts.store') }}">
            @csrf
            @if($errors->any())<div class="da-alert da-alert-error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
            <label>Item name<input name="item_name" value="{{ old('item_name') }}" required maxlength="150"></label>
            <label>Category
                <select name="category" required>
                    <option value="">Select a category</option>
                    @foreach($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Found at<input name="location" value="{{ old('location') }}" required maxlength="255"></label>
            <label>Found date<input type="date" name="found_date" value="{{ old('found_date', now()->toDateString()) }}" required max="{{ now()->toDateString() }}"></label>
            <label>Description<textarea name="description" required minlength="5" maxlength="2000">{{ old('description') }}</textarea></label>
            <p class="da-muted">If this matches a department asset flagged missing, the department will receive an alert. No student claim is created for that asset.</p>
            <div class="da-actions"><button class="da-btn da-btn-primary" type="submit">Submit Found Post</button><a class="da-btn da-btn-outline" href="{{ route('found-posts.index') }}">Cancel</a></div>
        </form>
    </main>
</div>
@endsection
