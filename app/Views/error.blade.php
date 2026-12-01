@extends('layouts.app')

@section('content')
<section class="panel error-panel">
    @if (!$user)
        <div class="auth-mobile-brand">@include('components.brand')</div>
    @endif
    <span class="empty-icon">@include('components.icon', ['name' => 'circle-help'])</span>
    <p class="eyebrow">Error {{ (int) $code }}</p>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>

    @include('components.button', [
        'label' => $user ? 'Back to dashboard' : 'Back to sign in',
        'url' => $user ? '/dashboard' : '/login',
    ])
</section>
@endsection
