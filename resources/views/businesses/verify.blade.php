@extends('layouts.app')

@section('title', $business->name . ' — Verify & Resolve | SiteSnap')

@section('content')
    @php
        $verified = is_array($business->verified_data) ? $business->verified_data : [];
        $conflictsPayload = is_array($business->conflicts) ? $business->conflicts : [];
        $possibleMatches = $conflictsPayload['possible_matches'] ?? [];
        $conflicts = $conflictsPayload['conflicts'] ?? [];
        $missingQuestions = $conflictsPayload['missing_questions'] ?? [];
        $hasPendingItems = ! empty($possibleMatches) || ! empty($conflicts) || ! empty($missingQuestions);
        $isReady = $business->status === \App\Models\Business::STATUS_READY && ! $hasPendingItems;
    @endphp

    @if (session('status'))
        <div class="{{ $isReady ? 'alert-success' : 'alert-info' }}" role="status">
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
            <strong>Please review your entries:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <span class="eyebrow" style="margin-bottom: 0;">Step 3 &middot; Verify &amp; Resolve</span>
            @if ($isReady)
                <span class="badge badge-success">Ready to Build</span>
            @else
                <span class="badge badge-warning">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
            @endif
        </div>

        <h1>{{ $business->name }}</h1>
        <p class="lead">
            Review what was confirmed from your documents, links, and web search. Resolve any conflicts or fill missing fields — anything left blank will never be invented.
        </p>

        @if ($isReady)
            <div class="alert-info" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <strong>Verified facts are locked and ready for website generation.</strong>
                    <div class="text-sm text-muted">
                        Proceed to build the site sections strictly from these confirmed facts.
                    </div>
                </div>
                <div class="actions-row">
                    <form action="{{ route('businesses.generate', $business) }}" method="POST" class="generate-site-form">
                        @csrf
                        <button type="submit" class="btn btn-ai generate-site-btn">
                            @include('partials.sparkle-icon')
                            <span>Build Website with AI</span>
                        </button>
                    </form>
                    @if ($business->sections()->exists())
                        <a href="{{ route('businesses.editor', $business) }}" class="btn btn-secondary">
                            Open Website Editor
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </section>

    @if ($hasPendingItems)
        <form action="{{ route('businesses.verify.store', $business) }}" method="POST" style="margin-top: 1.5rem;" class="js-loading-form" data-loading-text="Saving facts...">
            @csrf

            @if (! empty($possibleMatches))
                <section class="card">
                    <h2>1. Multiple Businesses Found</h2>
                    <p class="text-sm text-muted" style="margin-bottom: 1rem;">
                        We found multiple businesses with this name. Which one is yours?
                    </p>

                    <div class="radio-card-list">
                        @foreach ($possibleMatches as $index => $match)
                            <label class="radio-card">
                                <input
                                    type="radio"
                                    name="selected_match"
                                    value="{{ $index }}"
                                    {{ (string) old('selected_match') === (string) $index ? 'checked' : '' }}
                                >
                                <div class="radio-card-content">
                                    <div class="radio-card-header">
                                        <strong>{{ $match['name'] ?? $business->name }}</strong>
                                        @if (! empty($match['address']))
                                            <span class="badge badge-sky">{{ $match['address'] }}</span>
                                        @endif
                                    </div>
                                    @if (! empty($match['summary']))
                                        <p class="text-sm text-muted" style="margin: 0.375rem 0 0;">
                                            {{ $match['summary'] }}
                                        </p>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (! empty($conflicts))
                <section class="card">
                    <h2>Resolve Conflicts</h2>
                    <p class="text-sm text-muted" style="margin-bottom: 1rem;">
                        Different sources disagreed on the fields below. Choose the accurate value or enter one manually.
                    </p>

                    @foreach ($conflicts as $conflict)
                        @php
                            $field = $conflict['field'];
                            $label = $conflict['label'] ?? ucfirst(str_replace('_', ' ', $field));
                            $selectedChoice = old("conflict_choices.{$field}");
                        @endphp
                        <div class="conflict-block">
                            <h3 style="margin-bottom: 0.75rem;">{{ $label }}</h3>

                            <div class="radio-card-list">
                                @foreach ($conflict['options'] ?? [] as $option)
                                    <label class="radio-card">
                                        <input
                                            type="radio"
                                            name="conflict_choices[{{ $field }}]"
                                            value="{{ $option['value'] }}"
                                            {{ $selectedChoice === $option['value'] ? 'checked' : '' }}
                                        >
                                        <div class="radio-card-content">
                                            <div class="radio-card-header">
                                                <strong>{{ $option['value'] }}</strong>
                                                <span class="badge badge-sky">{{ $option['source'] ?? 'Source' }}</span>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach

                                <label class="radio-card">
                                    <input
                                        type="radio"
                                        name="conflict_choices[{{ $field }}]"
                                        value="__custom__"
                                        {{ $selectedChoice === '__custom__' ? 'checked' : '' }}
                                    >
                                    <div class="radio-card-content">
                                        <strong style="display: block; margin-bottom: 0.5rem;">Other / Enter manually</strong>
                                        <input
                                            type="text"
                                            name="conflict_custom[{{ $field }}]"
                                            value="{{ old("conflict_custom.{$field}") }}"
                                            class="form-control"
                                            placeholder="Type exact {{ strtolower($label) }}..."
                                        >
                                    </div>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            @if (! empty($missingQuestions))
                <section class="card">
                    <h2>Missing Information</h2>
                    <p class="text-sm text-muted" style="margin-bottom: 1rem;">
                        Leave blank if you don't want this shown — we never invent facts.
                    </p>

                    @foreach ($missingQuestions as $item)
                        @php
                            $field = $item['field'];
                        @endphp
                        <div class="form-group" style="{{ $loop->last ? 'margin-bottom: 0;' : '' }}">
                            <label class="form-label" for="missing-{{ $field }}">
                                {{ $item['question'] }}
                            </label>
                            <input
                                type="text"
                                id="missing-{{ $field }}"
                                name="missing_answers[{{ $field }}]"
                                value="{{ old("missing_answers.{$field}") }}"
                                class="form-control"
                                placeholder="{{ $item['placeholder'] ?? 'Leave blank to omit' }}"
                            >
                        </div>
                    @endforeach
                </section>
            @endif

            <section class="card">
                <div class="actions-row" style="justify-content: space-between;">
                    <button type="submit" class="btn btn-primary">
                        Save &amp; Confirm Facts
                    </button>
                    <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary">
                        Back to Data &amp; Sources
                    </a>
                </div>
            </section>
        </form>
    @endif

    <section class="card" style="margin-top: 1.5rem;">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <h2 style="margin-bottom: 0;">Confirmed Facts Preview</h2>
            <span class="badge">Undisputed &amp; Confirmed</span>
        </div>
        <p class="text-sm text-muted" style="margin-bottom: 1rem;">
            Only facts explicitly present in your sources or confirmed above appear here.
        </p>

        <div class="facts-list">
            <div class="meta-item">
                <div class="meta-label">Business Name</div>
                <div class="meta-value">{{ $verified['business_name'] ?? $business->name }}</div>
            </div>
            <div class="meta-item">
                <div class="meta-label">City</div>
                <div class="meta-value">{{ $verified['city'] ?? $business->city }}</div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Phone</div>
                <div class="meta-value">
                    @if (! empty($verified['phone']))
                        {{ $verified['phone'] }}
                    @else
                        <span class="text-muted">Not specified</span>
                    @endif
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Email</div>
                <div class="meta-value">
                    @if (! empty($verified['email']))
                        {{ $verified['email'] }}
                    @else
                        <span class="text-muted">Not specified</span>
                    @endif
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Address</div>
                <div class="meta-value">
                    @if (! empty($verified['address']))
                        {{ $verified['address'] }}
                    @else
                        <span class="text-muted">Not specified</span>
                    @endif
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Opening Hours</div>
                <div class="meta-value">
                    @if (! empty($verified['hours']))
                        {{ $verified['hours'] }}
                    @else
                        <span class="text-muted">Not specified</span>
                    @endif
                </div>
            </div>
        </div>

        @if (! empty($verified['tagline']) || ! empty($verified['description']))
            <div class="meta-item" style="margin-top: 0.875rem;">
                <div class="meta-label">Tagline &amp; Description</div>
                <div class="meta-value">
                    @if (! empty($verified['tagline']))
                        <strong style="display: block; margin-bottom: 0.25rem;">{{ $verified['tagline'] }}</strong>
                    @endif
                    @if (! empty($verified['description']))
                        <span>{{ $verified['description'] }}</span>
                    @endif
                </div>
            </div>
        @endif

        @if (! empty($verified['services']))
            <div class="meta-item" style="margin-top: 0.875rem;">
                <div class="meta-label">Verified Services / Products</div>
                <ul class="asset-list" style="margin-top: 0.5rem;">
                    @foreach ($verified['services'] as $service)
                        <li class="asset-card" style="background-color: var(--color-bg);">
                            <div class="asset-card-header">
                                <strong>{{ $service['name'] }}</strong>
                                @if (! empty($service['price']))
                                    <span class="badge badge-sky">{{ $service['price'] }}</span>
                                @endif
                            </div>
                            @if (! empty($service['description']))
                                <p class="text-sm text-muted" style="margin: 0.375rem 0 0;">
                                    {{ $service['description'] }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($isReady)
            <hr class="divider">
            <div class="actions-row" style="justify-content: space-between;">
                <form action="{{ route('businesses.generate', $business) }}" method="POST" class="generate-site-form">
                    @csrf
                    <button type="submit" class="btn btn-ai generate-site-btn">
                        @include('partials.sparkle-icon')
                        <span>Build Website with AI</span>
                    </button>
                </form>
                <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary">
                    Back to Data &amp; Sources
                </a>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.generate-site-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = form.querySelector('.generate-site-btn');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Building website with AI...';
                }
            });
        });
    </script>
@endpush
