@extends('layouts.app')
@section('title', 'Login | Makati Home Ville')
@section('bare', '1')

@section('content')
    <x-auth-shell title="Welcome back" subtitle="Log in to your Makati Home Ville account.">

        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-box">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <x-role-picker legend="Login as" :selected="old('role', 'Resident')" />

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
            >

            <label for="password">Password</label>
            <!-- Upang maging reusable ang password field sa iba't ibang pages -->
            <x-password-input
                id="password"
                name="password"
                autocomplete="current-password"
            />

            <div class="auth-aux">
                <a href="{{ route('password.request') }}">Forgot password?</a>
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <p>New resident? <a href="{{ route('register') }}">Create an account</a></p>
    </x-auth-shell>
@endsection
