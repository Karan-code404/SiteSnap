@extends('layouts.app')

@section('title', 'All Websites — SiteSnap')

@section('content')
    <div class="dashboard-header">
        <div>
            <span class="eyebrow">Workspace</span>
            <h1 style="margin-bottom: 0.25rem;">All Websites</h1>
            <p class="lead" style="margin-bottom: 0;">
                Manage your business drafts, edit generated sections, and open published websites.
            </p>
        </div>
        <a href="{{ route('home') }}" class="btn btn-primary">+ New Website</a>
    </div>

    <div class="stats-grid" aria-label="Website summary">
        <div class="stat-card">
            <div class="stat-label">Total Websites</div>
            <div class="stat-value">{{ $summary['total'] ?? $businesses->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Published Live</div>
            <div class="stat-value stat-value-sky">{{ $summary['published'] ?? $businesses->where('is_published', true)->count() }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Needs Review</div>
            <div class="stat-value">{{ $summary['needs_review'] ?? 0 }}</div>
        </div>
    </div>

    @if ($businesses->isEmpty())
        <section class="card" style="text-align: center; padding: 3rem 1.5rem;">
            <h2 style="margin-bottom: 0.5rem;">No websites created yet</h2>
            <p class="text-sm text-muted" style="max-width: 46ch; margin: 0 auto 1.25rem;">
                Submit your business details, brochures, links, and photos to build a fact-grounded website in minutes.
            </p>
            <a href="{{ route('home') }}" class="btn btn-primary">+ Create your first website</a>
        </section>
    @else
        <div class="business-card-grid">
            @foreach ($businesses as $business)
                @php
                    $badgeClass = match ($business->status) {
                        \App\Models\Business::STATUS_PUBLISHED => 'badge-success',
                        \App\Models\Business::STATUS_NEEDS_CLARIFICATION => 'badge-warning',
                        default => 'badge-sky',
                    };
                @endphp
                <article class="business-card">
                    <div class="business-card-top">
                        <div>
                            <h2 class="business-card-title">{{ $business->name }}</h2>
                            <span class="city-tag">{{ $business->city }}</span>
                        </div>
                        <span class="badge {{ $badgeClass }}">
                            {{ str_replace('_', ' ', ucfirst($business->status)) }}
                        </span>
                    </div>

                    <div class="business-card-meta">
                        <span>{{ $business->assets_count }} {{ Str::plural('file', $business->assets_count) }}</span>
                        <span>&middot;</span>
                        <span>{{ $business->sections_count }} {{ Str::plural('section', $business->sections_count) }}</span>
                        @if ($business->slug)
                            <span>&middot;</span>
                            <code>/{{ $business->slug }}</code>
                        @endif
                    </div>

                    <div class="business-card-actions">
                        <a href="{{ route('businesses.editor', $business) }}" class="btn btn-primary btn-sm">
                            Open Editor
                        </a>
                        <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary btn-sm">
                            Sources
                        </a>
                        @if ($business->is_published && $business->slug)
                            <a
                                href="{{ route('site.public', $business->slug) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-secondary btn-sm"
                            >
                                View Live
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
