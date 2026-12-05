<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'SiteSnap'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Lora:wght@600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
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
                        <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                        <span>+ New Website</span>
                    </a>
                    <a
                        href="{{ route('businesses.index') }}"
                        class="sidebar-link {{ request()->routeIs('businesses.index') ? 'is-active' : '' }}"
                    >
                        <svg class="nav-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        <span>All Websites</span>
                    </a>
                </div>

                @isset($workflowBusiness)
                    @php
                        $currentStep = $workflowStep ?? 2;
                        $hasSections = $workflowBusiness->relationLoaded('sections')
                            ? $workflowBusiness->sections->isNotEmpty()
                            : $workflowBusiness->sections()->exists();
                    @endphp
                    <div class="sidebar-divider"></div>
                    <div class="sidebar-group">
                        <div class="sidebar-section-label">Workflow</div>
                        <div class="sidebar-business-chip">
                            <strong>{{ $workflowBusiness->name }}</strong>
                            <span>{{ $workflowBusiness->city }}</span>
                        </div>

                        @php
                            $stepStates = [
                                1 => $currentStep === 1 ? 'is-active' : 'is-complete',
                                2 => $currentStep === 2 ? 'is-active' : ($currentStep > 2 ? 'is-complete' : ''),
                                3 => $currentStep === 3 ? 'is-active' : ($currentStep > 3 || $workflowBusiness->status !== \App\Models\Business::STATUS_DRAFT ? 'is-complete' : 'is-upcoming'),
                                4 => $currentStep === 4 ? 'is-active' : ($hasSections ? 'is-complete' : 'is-upcoming'),
                            ];
                            $checkSvg = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
                        @endphp
                        <ol class="workflow-steps">
                            <li class="workflow-step {{ $stepStates[1] }}">
                                <a href="{{ route('home') }}">
                                    <span class="step-indicator">{!! $stepStates[1] === 'is-complete' ? $checkSvg : '1' !!}</span>
                                    <span>Business Inputs</span>
                                </a>
                            </li>
                            <li class="workflow-step {{ $stepStates[2] }}">
                                <a href="{{ route('businesses.review', $workflowBusiness) }}">
                                    <span class="step-indicator">{!! $stepStates[2] === 'is-complete' ? $checkSvg : '2' !!}</span>
                                    <span>Data &amp; Sources</span>
                                </a>
                            </li>
                            <li class="workflow-step {{ $stepStates[3] }}">
                                @if ($currentStep >= 3 || $workflowBusiness->status !== \App\Models\Business::STATUS_DRAFT)
                                    <a href="{{ route('businesses.verify', $workflowBusiness) }}">
                                        <span class="step-indicator">{!! $stepStates[3] === 'is-complete' ? $checkSvg : '3' !!}</span>
                                        <span>Verify &amp; Resolve</span>
                                    </a>
                                @else
                                    <span>
                                        <span class="step-indicator">3</span>
                                        <span>Verify &amp; Resolve</span>
                                    </span>
                                @endif
                            </li>
                            <li class="workflow-step {{ $stepStates[4] }}">
                                @if ($currentStep === 4 || $hasSections)
                                    <a href="{{ route('businesses.editor', $workflowBusiness) }}">
                                        <span class="step-indicator">{!! $stepStates[4] === 'is-complete' ? $checkSvg : '4' !!}</span>
                                        <span>Website Editor</span>
                                    </a>
                                @else
                                    <span>
                                        <span class="step-indicator">4</span>
                                        <span>Website Editor</span>
                                    </span>
                                @endif
                            </li>
                        </ol>
                    </div>
                @endisset
            </nav>

            @auth
                @php
                    $authUser = auth()->user();
                    $parts = preg_split('/\s+/', trim((string) $authUser->name)) ?: [];
                    $initials = strtoupper(
                        substr($parts[0] ?? 'U', 0, 1).(isset($parts[1]) ? substr($parts[1], 0, 1) : '')
                    );
                @endphp
                <div class="sidebar-user-footer">
                    <div class="sidebar-user-row">
                        <div class="user-avatar" aria-hidden="true">{{ $initials }}</div>
                        <div class="sidebar-user-meta">
                            <strong>{{ $authUser->name }}</strong>
                            <span>{{ $authUser->email }}</span>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="js-loading-form" data-loading-text="Signing out...">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-xs btn-block">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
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
                    <span>Confirmed facts only</span>
                </div>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('app-sidebar');
            if (toggle && sidebar) {
                toggle.addEventListener('click', function () {
                    const isOpen = sidebar.classList.toggle('is-open');
                    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });
            }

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
