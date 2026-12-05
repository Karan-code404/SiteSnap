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
            <div>
                <div class="stat-label">Total Websites</div>
                <div class="stat-value stat-value-sky">{{ $summary['total'] ?? $businesses->count() }}</div>
            </div>
            <div class="stat-icon stat-icon-sky" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Published Live</div>
                <div class="stat-value stat-value-emerald">{{ $summary['published'] ?? $businesses->where('is_published', true)->count() }}</div>
            </div>
            <div class="stat-icon stat-icon-emerald" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Needs Review</div>
                <div class="stat-value stat-value-amber">{{ $summary['needs_review'] ?? 0 }}</div>
            </div>
            <div class="stat-icon stat-icon-amber" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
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
                    $cardAccentClass = match ($business->status) {
                        \App\Models\Business::STATUS_PUBLISHED => 'business-card-published',
                        \App\Models\Business::STATUS_NEEDS_CLARIFICATION => 'business-card-warning',
                        default => 'business-card-sky',
                    };
                @endphp
                <article class="business-card {{ $cardAccentClass }}">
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
