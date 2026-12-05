<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SiteSnap — Sign In')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-body">
    <div class="auth-split">
        <section class="auth-showcase" aria-label="SiteSnap overview">
            <div class="auth-showcase-inner">
                <a href="{{ route('login') }}" class="brand-mark">
                    <span class="brand-icon" aria-hidden="true">S</span>
                    <span>SiteSnap</span>
                </a>

                <div class="auth-showcase-copy">
                    <span class="eyebrow">AI Builds My Website</span>
                    <h1>Turn your business details into a live website in minutes.</h1>
                    <p class="auth-showcase-sub">
                        Upload your brochures, menus, links, and photos. SiteSnap verifies every fact before publishing — never inventing a phone number, price, or opening hour.
                    </p>
                </div>

                <div class="auth-mini-preview" aria-hidden="true">
                    <div class="auth-mini-bar">
                        <div class="preview-browser-dots">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                        <span class="auth-mini-url">sitesnap.app/site/sharma-sweets-ambala</span>
                    </div>
                    <div class="auth-mini-body">
                        <span class="badge badge-sky" style="margin-bottom: 0.5rem;">Ambala &middot; Verified</span>
                        <div class="auth-mini-title">Sharma Sweets</div>
                        <p class="auth-mini-text">Handcrafted traditional sweets and snacks since 1978.</p>
                        <div class="auth-mini-chips">
                            <span class="auth-mini-chip">Kaju Katli &middot; Rs 850/kg</span>
                            <span class="auth-mini-chip">Open 8 AM - 9 PM</span>
                        </div>
                    </div>
                </div>

                <ul class="auth-features">
                    <li>
                        <span class="auth-feature-icon auth-feature-emerald" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <strong>Zero Invented Facts</strong>
                            <span>Every detail is grounded strictly in your sources and confirmed by you.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-feature-icon auth-feature-indigo" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        </span>
                        <div>
                            <strong>Reads PDFs &amp; Links</strong>
                            <span>Extracts menus, brochures, and web listings with instant manual fallback.</span>
                        </div>
                    </li>
                    <li>
                        <span class="auth-feature-icon auth-feature-sky" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        </span>
                        <div>
                            <strong>1-Click Public URL</strong>
                            <span>Edit sections inline, refine with AI, and publish cleanly to a live slug.</span>
                        </div>
                    </li>
                </ul>
            </div>
        </section>

        <main class="auth-form-panel">
            <div class="auth-form-box">
                @yield('content')
            </div>
        </main>
    </div>

    <script>
        document.querySelectorAll('form.js-loading-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = form.querySelector('button[type="submit"]');
                if (!btn) {
                    return;
                }
                btn.disabled = true;
                if (form.dataset.loadingText) {
                    btn.textContent = form.dataset.loadingText;
                }
            });
        });

        document.querySelectorAll('.js-toggle-password').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.target);
                if (!input) {
                    return;
                }
                const isShowing = input.type === 'text';
                input.type = isShowing ? 'password' : 'text';
                button.setAttribute('aria-pressed', isShowing ? 'false' : 'true');
                button.setAttribute('aria-label', isShowing ? 'Show password' : 'Hide password');

                const eye = button.querySelector('.icon-eye');
                const eyeOff = button.querySelector('.icon-eye-off');
                if (eye && eyeOff) {
                    eye.hidden = !isShowing;
                    eyeOff.hidden = isShowing;
                }
            });
        });

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        document.querySelectorAll('input[data-email-check]').forEach(function (input) {
            const feedback = document.getElementById(input.dataset.emailCheck);
            if (!feedback) {
                return;
            }

            function evaluateEmail() {
                const value = input.value.trim();
                if (value === '') {
                    feedback.hidden = true;
                    feedback.textContent = '';
                    feedback.classList.remove('is-valid', 'is-invalid-hint');
                    return;
                }

                feedback.hidden = false;
                if (emailPattern.test(value)) {
                    feedback.textContent = 'Valid email structure';
                    feedback.classList.add('is-valid');
                    feedback.classList.remove('is-invalid-hint');
                } else {
                    feedback.textContent = 'Invalid email format (use e.g. name@example.com)';
                    feedback.classList.add('is-invalid-hint');
                    feedback.classList.remove('is-valid');
                }
            }

            input.addEventListener('input', evaluateEmail);
            evaluateEmail();
        });

        document.querySelectorAll('input[data-password-rules]').forEach(function (input) {
            const list = document.getElementById(input.dataset.passwordRules);
            if (!list) {
                return;
            }

            const confirmInput = document.querySelector('input[data-password-confirm="' + input.id + '"]');

            function updatePasswordMatch() {
                if (!confirmInput) {
                    return;
                }
                const matchEl = document.getElementById(confirmInput.dataset.matchFeedback);
                if (!matchEl) {
                    return;
                }
                if (confirmInput.value === '') {
                    matchEl.hidden = true;
                    matchEl.textContent = '';
                    matchEl.classList.remove('is-valid', 'is-invalid-hint');
                    return;
                }

                matchEl.hidden = false;
                if (confirmInput.value === input.value) {
                    matchEl.textContent = 'Passwords match';
                    matchEl.classList.add('is-valid');
                    matchEl.classList.remove('is-invalid-hint');
                } else {
                    matchEl.textContent = 'Passwords do not match';
                    matchEl.classList.add('is-invalid-hint');
                    matchEl.classList.remove('is-valid');
                }
            }

            function evaluatePassword() {
                const val = input.value;
                const checks = {
                    length: val.length >= 8,
                    upper: /[A-Z]/.test(val),
                    lower: /[a-z]/.test(val),
                    special: /[^A-Za-z0-9\s]/.test(val)
                };

                Object.keys(checks).forEach(function (rule) {
                    const row = list.querySelector('[data-rule="' + rule + '"]');
                    if (!row) {
                        return;
                    }
                    row.classList.toggle('is-met', checks[rule]);
                    row.classList.toggle('is-unmet', val.length > 0 && !checks[rule]);
                });

                updatePasswordMatch();
            }

            input.addEventListener('input', evaluatePassword);
            if (confirmInput) {
                confirmInput.addEventListener('input', updatePasswordMatch);
            }
            evaluatePassword();
        });
    </script>
</body>
</html>
