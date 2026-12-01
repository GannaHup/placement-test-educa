@extends('layouts.app')

@section('content')
<section class="login-card">
    <div class="auth-mobile-brand">@include('components.brand')</div>

    <div class="login-heading">
        <h1>Create account</h1>
        <p>Start managing your orders and payments.</p>
    </div>

    @include('components.alert', ['error' => $error ?? ''])

    <form action="/register" method="post" data-submit>
        @include('components.csrf')
        @include('components.field', [
            'label' => 'Full name', 'name' => 'name', 'type' => 'text', 'autocomplete' => 'name',
            'value' => $name ?? '', 'maxlength' => 100,
        ])
        @include('components.field', [
            'label' => 'Email address', 'name' => 'email', 'type' => 'email', 'autocomplete' => 'email',
            'placeholder' => 'you@example.com', 'value' => $email ?? '', 'maxlength' => 190,
        ])
        @include('components.field', [
            'label' => 'Password', 'name' => 'password', 'type' => 'password', 'autocomplete' => 'new-password',
            'value' => '', 'minlength' => 8, 'hint' => 'At least 8 characters; up to 72 bytes.',
        ])
        @include('components.field', [
            'label' => 'Confirm password', 'name' => 'password_confirmation', 'type' => 'password',
            'autocomplete' => 'new-password', 'value' => '', 'minlength' => 8,
        ])
        <button class="btn btn-primary w-100" data-busy="Creating account…">Create account</button>
    </form>

    <p class="login-foot">Already have an account? <a href="/login">Sign in</a></p>
</section>
@endsection
