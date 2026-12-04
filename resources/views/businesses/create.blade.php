@extends('layouts.app')

@section('title', 'SiteSnap — New Business Website')

@section('nav')
    <span class="badge">AI Builds My Website</span>
@endsection

@section('content')
    <section class="card">
        <span class="eyebrow">New Website</span>
        <h1>Submit your business details</h1>
        <p class="lead">
            Provide only real business information, links, and files. SiteSnap uses your submitted sources to build a structured website without inventing facts.
        </p>

        @if ($errors->any())
            <div class="alert-error" role="alert">
                <strong>Please fix the following before continuing:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('businesses.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-section form-section-first">
                <h2 class="form-section-title">Basic Details</h2>
                <p class="form-section-subtitle">Core identity and verified notes about the business.</p>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="name" class="form-label">Business Name <span class="text-muted">*</span></label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            placeholder="e.g. Sharma Sweets"
                            required
                        >
                        @error('name')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="city" class="form-label">City <span class="text-muted">*</span></label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            value="{{ old('city') }}"
                            class="form-control @error('city') is-invalid @enderror"
                            placeholder="e.g. Ambala"
                            required
                        >
                        @error('city')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="notes" class="form-label">Business Notes &amp; Key Facts</label>
                    <textarea
                        id="notes"
                        name="notes"
                        class="form-control @error('notes') is-invalid @enderror"
                        placeholder="Opening hours, address, phone number, specialties, or any exact facts you want included."
                    >{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Online Links</h2>
                <p class="form-section-subtitle">Optional links to your existing Google profile or social pages.</p>

                <div class="form-group">
                    <label for="google_business_url" class="form-label">Google Business Profile URL</label>
                    <input
                        type="url"
                        id="google_business_url"
                        name="google_business_url"
                        value="{{ old('google_business_url') }}"
                        class="form-control @error('google_business_url') is-invalid @enderror"
                        placeholder="https://maps.google.com/..."
                    >
                    @error('google_business_url')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="social_links" class="form-label">Social Links</label>
                    <textarea
                        id="social_links"
                        name="social_links"
                        class="form-control @error('social_links') is-invalid @enderror"
                        placeholder="https://instagram.com/yourbusiness&#10;https://facebook.com/yourbusiness"
                    >{{ old('social_links') }}</textarea>
                    <p class="form-hint">Enter one URL per line.</p>
                    @error('social_links')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Files &amp; Photos</h2>
                <p class="form-section-subtitle">Upload brochures, menus, price lists, and real business photos.</p>

                <div class="form-group">
                    <label for="pdfs" class="form-label">Brochures / Business PDFs</label>
                    <div class="file-drop-box">
                        <input
                            type="file"
                            id="pdfs"
                            name="pdfs[]"
                            class="file-input"
                            accept=".pdf,application/pdf"
                            multiple
                            data-file-preview="pdfs-list"
                        >
                        <ul id="pdfs-list" class="file-selected-list" aria-live="polite"></ul>
                    </div>
                    <p class="form-hint">PDF files only, up to 10 MB each.</p>
                    @if ($errors->has('pdfs') || $errors->has('pdfs.*'))
                        <p class="field-error">{{ $errors->first('pdfs') ?: $errors->first('pdfs.*') }}</p>
                    @endif
                </div>

                <div class="form-group">
                    <label for="price_lists" class="form-label">Price Lists / Menus</label>
                    <div class="file-drop-box">
                        <input
                            type="file"
                            id="price_lists"
                            name="price_lists[]"
                            class="file-input"
                            accept=".pdf,.txt,.csv,.jpg,.jpeg,.png"
                            multiple
                            data-file-preview="price-lists-list"
                        >
                        <ul id="price-lists-list" class="file-selected-list" aria-live="polite"></ul>
                    </div>
                    <p class="form-hint">PDF, TXT, CSV, JPG, or PNG, up to 10 MB each.</p>
                    @if ($errors->has('price_lists') || $errors->has('price_lists.*'))
                        <p class="field-error">{{ $errors->first('price_lists') ?: $errors->first('price_lists.*') }}</p>
                    @endif
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="photos" class="form-label">Business Photos</label>
                    <div class="file-drop-box">
                        <input
                            type="file"
                            id="photos"
                            name="photos[]"
                            class="file-input"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            multiple
                            data-file-preview="photos-list"
                        >
                        <ul id="photos-list" class="file-selected-list" aria-live="polite"></ul>
                    </div>
                    <p class="form-hint">JPG, PNG, or WEBP images, up to 5 MB each.</p>
                    @if ($errors->has('photos') || $errors->has('photos.*'))
                        <p class="field-error">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
                    @endif
                </div>
            </div>

            <hr class="divider">

            <div class="actions-row">
                <button type="submit" class="btn btn-primary">Save &amp; Continue to Review</button>
                <span class="text-sm text-muted">Saved as a draft in MySQL before AI analysis.</span>
            </div>
        </form>
    </section>

    @if ($recentBusinesses->isNotEmpty())
        <section class="recent-section" aria-labelledby="recent-websites-heading">
            <h2 id="recent-websites-heading" style="margin-bottom: 0.75rem;">Recent Websites</h2>
            <ul class="recent-list">
                @foreach ($recentBusinesses as $business)
                    <li class="recent-item">
                        <div class="recent-item-meta">
                            <strong>{{ $business->name }}</strong>
                            <span class="text-sm text-muted">{{ $business->city }}</span>
                            <span class="badge">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
                            @if ($business->assets_count > 0)
                                <span class="text-xs text-muted">{{ $business->assets_count }} {{ Str::plural('file', $business->assets_count) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary">Open</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('input[type="file"][data-file-preview]').forEach(function (input) {
            input.addEventListener('change', function () {
                const list = document.getElementById(input.dataset.filePreview);
                if (!list) {
                    return;
                }

                list.innerHTML = '';

                Array.from(input.files || []).forEach(function (file) {
                    const item = document.createElement('li');

                    const nameSpan = document.createElement('span');
                    nameSpan.textContent = file.name;

                    const sizeSpan = document.createElement('span');
                    sizeSpan.className = 'text-xs text-muted';
                    const sizeKb = Math.max(1, Math.round(file.size / 1024));
                    sizeSpan.textContent = sizeKb >= 1024
                        ? (sizeKb / 1024).toFixed(1) + ' MB'
                        : sizeKb + ' KB';

                    item.appendChild(nameSpan);
                    item.appendChild(sizeSpan);
                    list.appendChild(item);
                });
            });
        });
    </script>
@endpush
