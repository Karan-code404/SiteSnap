@extends('layouts.auth')

@section('title', 'Sign In — SiteSnap')

@section('content')
    <div class="auth-form-header">
        <span class="eyebrow">Welcome back</span>
        <h2>Sign in to SiteSnap</h2>
        <p class="text-sm text-muted">Access your business drafts, verification steps, and live sites.</p>
    </div>

    @if ($errors->any())
        <div class="alert-error" role="alert">
            <strong>Unable to sign in:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login.store') }}" method="POST" class="js-loading-form" data-loading-text="Signing in...">
        @csrf

        <div class="form-group">
            <label for="email" class="form-label">Email address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                class="form-control @error('email') is-invalid @enderror"
                placeholder="you@example.com"
                data-email-check="email-feedback"
                required
                autofocus
            >
            <p id="email-feedback" class="live-feedback" aria-live="polite" hidden></p>
            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <div class="password-input-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Enter your password"
                    required
                >
                @include('auth.partials.password-toggle', ['target' => 'password'])
            </div>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group auth-remember-row">
            <label class="auth-checkbox-label">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>Remember me on this device</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <p class="auth-switch-link text-sm text-muted">
        Don't have an account?
        <a href="{{ route('register') }}">Create an account</a>
    </p>
@endsection
