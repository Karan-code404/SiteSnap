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
                required
            >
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
                    required
                >
                @include('auth.partials.password-toggle', ['target' => 'password'])
            </div>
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
                    required
                >
                @include('auth.partials.password-toggle', ['target' => 'password_confirmation'])
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="auth-switch-link text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}">Sign in</a>
    </p>
@endsection
