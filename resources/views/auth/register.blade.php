@extends('layouts.auth')

@section('title', 'Create Account — SiteSnap')

@section('content')
    <div class="auth-form-header">
        <span class="eyebrow">Get started</span>
        <h2>Create your SiteSnap account</h2>
        <p class="text-sm text-muted">Save business drafts, verify facts, and publish your website.</p>
    </div>

    @if ($errors->any())
        <div class="alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('register.store') }}" method="POST" class="js-loading-form" data-loading-text="Creating account...">
        @csrf

        <div class="form-group">
            <label for="name" class="form-label">Full name</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                class="form-control @error('name') is-invalid @enderror"
                placeholder="e.g. Karan Sharma"
                required
                autofocus
            >
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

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
                    placeholder="Minimum 8 characters"
                    data-password-rules="password-checklist"
                    required
                >
                @include('auth.partials.password-toggle', ['target' => 'password'])
            </div>
            <ul id="password-checklist" class="password-checklist" aria-live="polite">
                <li data-rule="length">
                    <span class="rule-dot" aria-hidden="true"></span>
                    <span>At least 8 characters</span>
                </li>
                <li data-rule="upper">
                    <span class="rule-dot" aria-hidden="true"></span>
                    <span>At least 1 uppercase letter (A-Z)</span>
                </li>
                <li data-rule="lower">
                    <span class="rule-dot" aria-hidden="true"></span>
                    <span>At least 1 lowercase letter (a-z)</span>
                </li>
                <li data-rule="special">
                    <span class="rule-dot" aria-hidden="true"></span>
                    <span>At least 1 special character (!@#$%...)</span>
                </li>
            </ul>
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation" class="form-label">Confirm password</label>
            <div class="password-input-wrap">
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-control"
                    placeholder="Re-enter your password"
                    data-password-confirm="password"
                    data-match-feedback="password-match-feedback"
                    required
                >
                @include('auth.partials.password-toggle', ['target' => 'password_confirmation'])
            </div>
            <p id="password-match-feedback" class="live-feedback" aria-live="polite" hidden></p>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="auth-switch-link text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
