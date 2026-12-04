<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'SiteSnap'))</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
    <div class="app-shell">
        <header class="mobile-topbar">
            <a href="{{ route('home') }}" class="brand-mark">
                <span class="brand-icon" aria-hidden="true">S</span>
                <span>SiteSnap</span>
            </a>
            <button type="button" class="btn btn-secondary mobile-menu-btn" id="sidebar-toggle" aria-expanded="false" aria-controls="app-sidebar">
                Menu
            </button>
        </header>

        <aside class="app-sidebar" id="app-sidebar" aria-label="Workspace navigation">
            <div class="sidebar-header">
                <a href="{{ route('home') }}" class="brand-mark">
                    <span class="brand-icon" aria-hidden="true">S</span>
                    <span>SiteSnap</span>
                </a>
                <p class="sidebar-tagline">Fact-grounded website builder</p>
            </div>

            <nav class="sidebar-nav">
                <div class="sidebar-group">
                    <a
                        href="{{ route('home') }}"
                        class="sidebar-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
                    >
                        + New Website
                    </a>
                    <a
                        href="{{ route('businesses.index') }}"
                        class="sidebar-link {{ request()->routeIs('businesses.index') ? 'is-active' : '' }}"
                    >
                        All Websites
                    </a>
                </div>

                @isset($workflowBusiness)
                    @php
                        $currentStep = $workflowStep ?? 2;
                    @endphp
                    <div class="sidebar-divider"></div>
                    <div class="sidebar-group">
                        <div class="sidebar-section-label">Workflow</div>
                        <div class="sidebar-business-chip">
                            <strong>{{ $workflowBusiness->name }}</strong>
                            <span>{{ $workflowBusiness->city }}</span>
                        </div>

                        @php
                            $hasSections = $workflowBusiness->relationLoaded('sections')
                                ? $workflowBusiness->sections->isNotEmpty()
                                : $workflowBusiness->sections()->exists();
                        @endphp
                        <ol class="workflow-steps">
                            <li class="workflow-step {{ $currentStep === 1 ? 'is-active' : 'is-complete' }}">
                                <a href="{{ route('home') }}">1. Business Inputs</a>
                            </li>
                            <li class="workflow-step {{ $currentStep === 2 ? 'is-active' : ($currentStep > 2 ? 'is-complete' : '') }}">
                                <a href="{{ route('businesses.review', $workflowBusiness) }}">2. Data &amp; Sources</a>
                            </li>
                            <li class="workflow-step {{ $currentStep === 3 ? 'is-active' : ($currentStep > 3 || $workflowBusiness->status !== \App\Models\Business::STATUS_DRAFT ? 'is-complete' : 'is-upcoming') }}">
                                @if ($currentStep >= 3 || $workflowBusiness->status !== \App\Models\Business::STATUS_DRAFT)
                                    <a href="{{ route('businesses.verify', $workflowBusiness) }}">3. Verify &amp; Resolve</a>
                                @else
                                    <span>3. Verify &amp; Resolve</span>
                                @endif
                            </li>
                            <li class="workflow-step {{ $currentStep === 4 ? 'is-active' : ($hasSections ? 'is-complete' : 'is-upcoming') }}">
                                @if ($currentStep === 4 || $hasSections)
                                    <a href="{{ route('businesses.editor', $workflowBusiness) }}">4. Website Editor</a>
                                @else
                                    <span>4. Website Editor</span>
                                @endif
                            </li>
                        </ol>
                    </div>
                @endisset
            </nav>

            <div class="sidebar-footer">
                <span>Confirmed facts only</span>
            </div>
        </aside>

        <div class="app-workspace">
            <main class="workspace-main">
                <div class="workspace-container">
                    @yield('content')
                </div>
            </main>

            <footer class="workspace-footer">
                <div class="workspace-container workspace-footer-inner">
                    <span>SiteSnap &middot; AI Builds My Website</span>
                    <span>Laravel {{ app()->version() }}</span>
                </div>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('app-sidebar');
            if (!toggle || !sidebar) {
                return;
            }

            toggle.addEventListener('click', function () {
                const isOpen = sidebar.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.querySelectorAll('form.js-loading-form').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (!submitBtn) {
                        return;
                    }
                    submitBtn.disabled = true;
                    if (form.dataset.loadingText) {
                        submitBtn.textContent = form.dataset.loadingText;
                    }
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
