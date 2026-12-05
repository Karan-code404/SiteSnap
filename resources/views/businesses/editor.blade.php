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

    @if ($errors->any())
        <div class="alert-error" role="alert">
            <strong>Please review your changes:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="editor-toolbar">
        <div class="editor-toolbar-meta">
            <div>
                <span class="eyebrow" style="margin-bottom: 0.125rem;">Step 4 &middot; Website Editor &amp; Preview</span>
                <div class="actions-row" style="gap: 0.5rem;">
                    <strong style="font-size: 1.0625rem;">{{ $business->name }}</strong>
                    <span class="badge {{ $business->is_published ? 'badge-success' : 'badge-sky' }}">
                        {{ $business->is_published ? 'Published' : str_replace('_', ' ', ucfirst($business->status)) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="editor-toolbar-actions">
            <form action="{{ route('businesses.generate', $business) }}" method="POST" id="regenerate-site-form">
                @csrf
                <button type="submit" class="btn btn-ai btn-sm" id="regenerate-site-btn">
                    @include('partials.sparkle-icon')
                    <span>Regenerate Full Site</span>
                </button>
            </form>

            @if ($business->is_published)
                <form action="{{ route('businesses.unpublish', $business) }}" method="POST" class="js-submit-loading" data-loading-text="Unpublishing...">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">
                        Unpublish
                    </button>
                </form>
            @else
                <form action="{{ route('businesses.publish', $business) }}" method="POST" class="publish-inline-form js-submit-loading" data-loading-text="Publishing...">
                    @csrf
                    <input
                        type="text"
                        name="slug"
                        value="{{ old('slug', $business->slug) }}"
                        class="form-control publish-slug-input"
                        placeholder="custom-url-slug"
                        aria-label="Custom public URL slug"
                    >
                    <button type="submit" class="btn btn-primary btn-sm">
                        Publish Website
                    </button>
                </form>
            @endif
        </div>
    </div>

    @php
        $activeTheme = $business->verified_data['theme_color'] ?? 'sky';
    @endphp
    <div class="theme-picker-bar" aria-label="Public website color theme">
        <div>
            <strong class="text-sm">Site Theme</strong>
            <span class="text-xs text-muted" style="margin-left: 0.375rem;">Applies to your preview and public link</span>
        </div>

        <form action="{{ route('businesses.theme', $business) }}" method="POST" class="theme-swatch-list">
            @csrf
            @foreach (\App\Models\Business::THEME_PALETTES as $themeKey => $palette)
                <button
                    type="submit"
                    name="theme_color"
                    value="{{ $themeKey }}"
                    class="theme-swatch-btn {{ $activeTheme === $themeKey ? 'is-active' : '' }}"
                    style="--swatch-color: {{ $palette['accent'] }};"
                    aria-pressed="{{ $activeTheme === $themeKey ? 'true' : 'false' }}"
                >
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span>{{ $palette['label'] }}</span>
                </button>
            @endforeach
        </form>
    </div>

    @if ($business->is_published && $business->slug)
        @php
            $publicUrl = route('site.public', $business->slug);
        @endphp
        <div class="alert-info published-banner">
            <div>
                <strong>Live Public Website:</strong>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" id="public-site-link">
                    {{ $publicUrl }}
                </a>
            </div>
            <div class="actions-row">
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                    Open Site
                </a>
                <button type="button" class="btn btn-primary btn-sm" id="copy-public-link-btn" data-url="{{ $publicUrl }}">
                    Copy Link
                </button>
            </div>
        </div>
    @endif

    @if ($sections->isEmpty())
        <section class="card">
            <h2>No website sections generated yet</h2>
            <p class="lead">
                Generate the 5 website sections strictly from your verified facts in Step 3.
            </p>
            <form action="{{ route('businesses.generate', $business) }}" method="POST" id="empty-generate-form">
                @csrf
                <button type="submit" class="btn btn-ai" id="empty-generate-btn">
                    @include('partials.sparkle-icon')
                    <span>Build Website with AI</span>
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
                    {{ route('site.public', $business->slug ?: 'preview') }}
                </div>
                <span class="badge">{{ $business->is_published ? 'Live' : 'Draft Preview' }}</span>
            </div>

            @include('site.partials.template', [
                'business' => $business,
                'sections' => $sections,
                'photos' => $photos,
                'editable' => true,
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

            document.querySelectorAll('.js-submit-loading').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = form.dataset.loadingText || 'Working...';
                    }
                });
            });

            document.querySelectorAll('.js-regen-section-form').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const btn = form.querySelector('.js-regen-section-btn');
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = 'Regenerating...';
                    }
                });
            });

            document.querySelectorAll('.js-toggle-panel').forEach(function (button) {
                button.addEventListener('click', function () {
                    const target = document.getElementById(button.dataset.target);
                    const sibling = document.getElementById(button.dataset.sibling);
                    if (sibling) {
                        sibling.hidden = true;
                    }
                    if (target) {
                        target.hidden = !target.hidden;
                    }
                });
            });

            document.querySelectorAll('.js-close-panel').forEach(function (button) {
                button.addEventListener('click', function () {
                    const target = document.getElementById(button.dataset.target);
                    if (target) {
                        target.hidden = true;
                    }
                });
            });

            document.querySelectorAll('.js-add-service-row').forEach(function (button) {
                button.addEventListener('click', function () {
                    const container = document.getElementById(button.dataset.container);
                    if (!container) {
                        return;
                    }

                    const index = Date.now() + '-' + Math.floor(Math.random() * 1000);
                    const row = document.createElement('div');
                    row.className = 'service-edit-row';
                    row.innerHTML =
                        '<input type="text" name="items[' + index + '][name]" class="form-control" placeholder="Item / service name" required>' +
                        '<input type="text" name="items[' + index + '][price]" class="form-control" placeholder="Price (optional)">' +
                        '<input type="text" name="items[' + index + '][description]" class="form-control" placeholder="Description (optional)">' +
                        '<button type="button" class="btn btn-secondary btn-xs js-remove-service-row">Remove</button>';
                    container.appendChild(row);
                });
            });

            document.addEventListener('click', function (event) {
                if (event.target && event.target.classList.contains('js-remove-service-row')) {
                    const row = event.target.closest('.service-edit-row');
                    if (row) {
                        row.remove();
                    }
                }
            });

            const copyBtn = document.getElementById('copy-public-link-btn');
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    const url = copyBtn.dataset.url || '';
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(url).then(function () {
                            copyBtn.textContent = 'Copied!';
                            setTimeout(function () {
                                copyBtn.textContent = 'Copy Link';
                            }, 1800);
                        });
                    } else {
                        const input = document.createElement('input');
                        input.value = url;
                        document.body.appendChild(input);
                        input.select();
                        document.execCommand('copy');
                        document.body.removeChild(input);
                        copyBtn.textContent = 'Copied!';
                        setTimeout(function () {
                            copyBtn.textContent = 'Copy Link';
                        }, 1800);
                    }
                });
            }
        })();
    </script>
@endpush
