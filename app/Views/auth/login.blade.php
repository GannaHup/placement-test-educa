@extends('layouts.app')

@section('content')
<section class="login-card">
    <div class="auth-mobile-brand">@include('components.brand')</div>

    <div class="login-heading">
        <h1>Sign in</h1>
        <p>Manage your orders and payments.</p>
    </div>

    @include('components.alert', ['error' => $error ?? ''])

    <form action="/login" method="post" data-submit>
        @include('components.csrf')

        @include('components.field', [
            'label' => 'Email address',
            'name' => 'email',
            'type' => 'email',
            'autocomplete' => 'username',
            'placeholder' => 'you@example.com',
            'value' => $email ?? '',
        ])
        @include('components.field', [
            'label' => 'Password',
            'name' => 'password',
            'type' => 'password',
            'autocomplete' => 'current-password',
        ])

        <button class="btn btn-primary w-100" data-busy="Signing in…">Sign in</button>
    </form>

    <p class="login-foot">New to Orderly? <a href="/register">Create an account</a></p>
</section>
@endsection
