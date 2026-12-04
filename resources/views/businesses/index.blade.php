@extends('layouts.app')

@section('title', 'All Websites — SiteSnap')

@section('content')
    <section class="card">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <div>
                <span class="eyebrow">Directory</span>
                <h1 style="margin-bottom: 0.25rem;">All Websites</h1>
                <p class="lead" style="margin-bottom: 0;">
                    Open an existing business draft or start a new submission.
                </p>
            </div>
            <a href="{{ route('home') }}" class="btn btn-primary">+ New Website</a>
        </div>

        <hr class="divider">

        @if ($businesses->isEmpty())
            <div class="surface">
                <p class="text-sm text-muted" style="margin-bottom: 0.75rem;">
                    No business submissions saved yet.
                </p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm">Create your first website</a>
            </div>
        @else
            <ul class="recent-list">
                @foreach ($businesses as $business)
                    <li class="recent-item">
                        <div class="recent-item-meta">
                            <strong>{{ $business->name }}</strong>
                            <span class="text-sm text-muted">{{ $business->city }}</span>
                            <span class="badge badge-sky">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
                            <span class="text-xs text-muted">{{ $business->assets_count }} {{ Str::plural('file', $business->assets_count) }}</span>
                        </div>
                        <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary btn-sm">Open</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
