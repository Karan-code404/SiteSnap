@extends('layouts.app')

@section('title', $business->name . ' — Data & Sources | SiteSnap')

@section('content')
    @if (session('status'))
        <div class="alert-info" role="status">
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
            <strong>Please check your submission:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $rawInputs = $business->raw_inputs ?? [];
        $googleUrl = $rawInputs['google_business_url'] ?? null;
        $socialLinks = $rawInputs['social_links'] ?? [];
        $notes = $rawInputs['notes'] ?? null;
        $scrapeResults = $rawInputs['scrape_results'] ?? [];

        $pdfs = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PDF);
        $priceLists = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PRICE_LIST);
        $photos = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PHOTO);
        $documentAssets = $pdfs->concat($priceLists);

        $configuredUrls = [];
        if (is_string($googleUrl) && trim($googleUrl) !== '') {
            $configuredUrls[] = trim($googleUrl);
        }
        if (is_array($socialLinks)) {
            foreach ($socialLinks as $socialLink) {
                if (is_string($socialLink) && trim($socialLink) !== '') {
                    $configuredUrls[] = trim($socialLink);
                }
            }
        }
        $configuredUrls = array_values(array_unique($configuredUrls));

        $hasExtractedDocuments = $documentAssets->contains(fn ($asset) => $asset->extracted_text !== null);
        $hasScrapedLinks = ! empty($scrapeResults);
        $hasRunExtraction = $hasExtractedDocuments || $hasScrapedLinks;
    @endphp

    <section class="card">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <span class="eyebrow" style="margin-bottom: 0;">Step 2 &middot; Data &amp; Sources</span>
            <span class="badge badge-sky">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
        </div>

        <h1>{{ $business->name }}</h1>
        <p class="lead">
            {{ $business->city }} &middot; Slug: <code>{{ $business->slug }}</code>
        </p>

        <div class="alert-info" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <strong>Extract text from files and scan submitted links</strong>
                <div class="text-sm text-muted">
                    Reads PDFs, TXT/CSV price lists, and public web pages. Blocked social links fall back to manual paste below.
                </div>
            </div>
            <form action="{{ route('businesses.extract', $business) }}" method="POST">
                @csrf
                <button type="submit" class="btn {{ $hasRunExtraction ? 'btn-secondary' : 'btn-primary' }}">
                    {{ $hasRunExtraction ? 'Re-run Source Extraction' : 'Extract Text & Scan Links' }}
                </button>
            </form>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <div class="meta-label">Google Business Profile</div>
                <div class="meta-value">
                    @if ($googleUrl)
                        <a href="{{ $googleUrl }}" target="_blank" rel="noopener noreferrer">{{ $googleUrl }}</a>
                    @else
                        <span class="text-muted">Not provided</span>
                    @endif
                </div>
            </div>

            <div class="meta-item">
                <div class="meta-label">Social Links</div>
                <div class="meta-value">
                    @if (! empty($socialLinks))
                        <ul style="margin: 0; padding-left: 1.125rem;">
                            @foreach ($socialLinks as $link)
                                <li>
                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ $link }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-muted">None provided</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="meta-item" style="margin-top: 1rem;">
            <div class="meta-label">Business Notes</div>
            <div class="meta-value">
                @if ($notes)
                    {!! nl2br(e($notes)) !!}
                @else
                    <span class="text-muted">No notes provided</span>
                @endif
            </div>
        </div>

        <hr class="divider">

        <h2>Uploaded Files &amp; Extracted Text</h2>
        @if ($documentAssets->isEmpty())
            <p class="text-sm text-muted">No PDFs or price lists uploaded.</p>
        @else
            <ul class="asset-list">
                @foreach ($documentAssets as $asset)
                    <li class="asset-card">
                        <div class="asset-card-header">
                            <div class="actions-row">
                                <strong>{{ $asset->original_name }}</strong>
                                <span class="badge">
                                    {{ $asset->type === \App\Models\BusinessAsset::TYPE_PDF ? 'PDF' : 'Price List' }}
                                </span>
                            </div>

                            @if ($asset->extracted_text !== null)
                                <span class="badge badge-success">Text Extracted</span>
                            @else
                                <span class="badge">Pending Extraction</span>
                            @endif
                        </div>

                        @if ($asset->extracted_text !== null)
                            <details class="extract-details" open>
                                <summary>Extracted text preview</summary>
                                <div class="extract-preview">{{ $asset->extracted_text }}</div>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <hr class="divider">

        <h2>Online Link Scanning</h2>
        @if (empty($configuredUrls))
            <p class="text-sm text-muted">No Google Business or social links were submitted.</p>
        @elseif (! $hasScrapedLinks)
            <div class="link-source-list">
                @foreach ($configuredUrls as $url)
                    <div class="link-source-card">
                        <div class="link-source-header">
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="link-source-url">{{ $url }}</a>
                            <span class="badge">Not Scanned Yet</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="link-source-list">
                @foreach ($scrapeResults as $item)
                    @php
                        $isBlocked = ($item['status'] ?? 'blocked') === 'blocked';
                        $itemUrl = $item['url'] ?? '';
                        $manualValue = old('url') === $itemUrl
                            ? old('manual_text')
                            : ($item['manual_text'] ?? '');
                    @endphp
                    <div class="link-source-card">
                        <div class="link-source-header">
                            <a href="{{ $itemUrl }}" target="_blank" rel="noopener noreferrer" class="link-source-url">{{ $itemUrl }}</a>
                            @if ($isBlocked)
                                <span class="badge badge-warning">Blocked by Site</span>
                            @else
                                <span class="badge badge-success">Read Successfully</span>
                            @endif
                        </div>

                        @if (! $isBlocked && ! empty($item['extracted_text']))
                            <details class="extract-details" open>
                                <summary>Extracted page snippet</summary>
                                <div class="extract-preview">{{ $item['extracted_text'] }}</div>
                            </details>
                        @elseif ($isBlocked)
                            @if (! empty($item['reason']))
                                <p class="text-xs text-muted" style="margin: 0.5rem 0 0;">
                                    Reason: {{ $item['reason'] }}
                                </p>
                            @endif

                            <form action="{{ route('businesses.manual-fallback', $business) }}" method="POST" class="fallback-box">
                                @csrf
                                <input type="hidden" name="url" value="{{ $itemUrl }}">
                                <div class="form-group" style="margin-bottom: 0.75rem;">
                                    <label class="form-label" for="manual-{{ $loop->index }}">
                                        We couldn't read this link automatically. Paste your bio, services, or contact details here:
                                    </label>
                                    <textarea
                                        id="manual-{{ $loop->index }}"
                                        name="manual_text"
                                        class="form-control"
                                        placeholder="Paste business hours, bio, phone, address, or services from this page..."
                                        required
                                    >{{ $manualValue }}</textarea>
                                </div>
                                <div class="actions-row">
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    @if (! empty($item['manual_text']))
                                        <span class="badge badge-sky">Manual details saved</span>
                                    @endif
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <hr class="divider">

        <h2>Uploaded Photos</h2>
        @if ($photos->isEmpty())
            <p class="text-sm text-muted">No photos uploaded.</p>
        @else
            <div class="photo-grid">
                @foreach ($photos as $photo)
                    <figure class="photo-card" style="margin: 0;">
                        <img
                            src="{{ asset('storage/' . $photo->file_path) }}"
                            alt="{{ $photo->original_name }}"
                            class="photo-thumb"
                        >
                        <figcaption class="photo-caption">{{ $photo->original_name }}</figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        <hr class="divider">

        <div class="actions-row" style="justify-content: space-between;">
            <div class="actions-row">
                <form action="{{ route('businesses.analyze', $business) }}" method="POST" id="analyze-form">
                    @csrf
                    <button type="submit" class="btn btn-primary" id="analyze-submit-btn">
                        Next: Analyze with AI &amp; Check Conflicts
                    </button>
                </form>

                @if ($business->status !== \App\Models\Business::STATUS_DRAFT)
                    <a href="{{ route('businesses.verify', $business) }}" class="btn btn-secondary">
                        Open Step 3: Verify &amp; Resolve
                    </a>
                @endif
            </div>
            <a href="{{ route('home') }}" class="btn btn-secondary">Back to Form</a>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('analyze-form');
            const btn = document.getElementById('analyze-submit-btn');
            if (!form || !btn) {
                return;
            }

            form.addEventListener('submit', function () {
                btn.disabled = true;
                btn.textContent = 'Analyzing sources & searching web...';
            });
        })();
    </script>
@endpush
