@extends('layouts.app')

@section('title', 'All Websites — SiteSnap')

@section('content')
    <section class="card">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <div>
                <span class="eyebrow">Directory</span>
                <h1 style="margin-bottom: 0.25rem;">All Websites</h1>
                <p class="lead" style="margin-bottom: 0;">
                    Open an existing business draft, jump to the editor, or view published websites.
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
                    @php
                        $badgeClass = match ($business->status) {
                            \App\Models\Business::STATUS_PUBLISHED => 'badge-success',
                            \App\Models\Business::STATUS_NEEDS_CLARIFICATION => 'badge-warning',
                            default => 'badge-sky',
                        };
                    @endphp
                    <li class="recent-item">
                        <div class="recent-item-meta">
                            <strong>{{ $business->name }}</strong>
                            <span class="text-sm text-muted">{{ $business->city }}</span>
                            <span class="badge {{ $badgeClass }}">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
                            <span class="text-xs text-muted">{{ $business->assets_count }} {{ Str::plural('file', $business->assets_count) }}</span>
                        </div>
                        <div class="actions-row">
                            <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary btn-sm">Review</a>
                            <a href="{{ route('businesses.editor', $business) }}" class="btn btn-secondary btn-sm">Editor</a>
                            @if ($business->is_published && $business->slug)
                                <a
                                    href="{{ route('site.public', $business->slug) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-primary btn-sm"
                                >
                                    View Live
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
