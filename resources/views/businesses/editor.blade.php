@extends('layouts.app')

@section('title', $business->name . ' — Website Editor | SiteSnap')

@section('content')
    @if (session('status'))
        <div class="alert-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert-error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <div class="editor-toolbar">
        <div class="editor-toolbar-meta">
            <div>
                <span class="eyebrow" style="margin-bottom: 0.125rem;">Step 4 &middot; Website Editor &amp; Preview</span>
                <div class="actions-row" style="gap: 0.5rem;">
                    <strong style="font-size: 1.0625rem;">{{ $business->name }}</strong>
                    <span class="badge badge-sky">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
                </div>
            </div>
        </div>

        <div class="editor-toolbar-actions">
            <button type="button" class="btn btn-secondary btn-sm" disabled title="Coming in Stage 6">
                Edit Section
            </button>
            <button type="button" class="btn btn-secondary btn-sm" disabled title="Coming in Stage 6">
                Regenerate Section
            </button>
            <form action="{{ route('businesses.generate', $business) }}" method="POST" id="regenerate-site-form">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm" id="regenerate-site-btn">
                    Regenerate Full Site
                </button>
            </form>
            <button type="button" class="btn btn-primary btn-sm" disabled title="Coming in Stage 6">
                Publish Website
            </button>
        </div>
    </div>

    @if ($sections->isEmpty())
        <section class="card">
            <h2>No website sections generated yet</h2>
            <p class="lead">
                Generate the 5 website sections strictly from your verified facts in Step 3.
            </p>
            <form action="{{ route('businesses.generate', $business) }}" method="POST" id="empty-generate-form">
                @csrf
                <button type="submit" class="btn btn-primary" id="empty-generate-btn">
                    Build Website with AI
                </button>
            </form>
        </section>
    @else
        <div class="preview-browser-frame">
            <div class="preview-browser-bar">
                <div class="preview-browser-dots" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <div class="preview-browser-url">
                    {{ url('/site/' . $business->slug) }}
                </div>
                <span class="badge">Preview</span>
            </div>

            @include('site.partials.template', [
                'business' => $business,
                'sections' => $sections,
                'photos' => $photos,
            ])
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            [
                ['regenerate-site-form', 'regenerate-site-btn', 'Regenerating website...'],
                ['empty-generate-form', 'empty-generate-btn', 'Building website with AI...']
            ].forEach(function (pair) {
                const form = document.getElementById(pair[0]);
                const btn = document.getElementById(pair[1]);
                if (!form || !btn) {
                    return;
                }
                form.addEventListener('submit', function () {
                    btn.disabled = true;
                    btn.textContent = pair[2];
                });
            });
        })();
    </script>
@endpush
