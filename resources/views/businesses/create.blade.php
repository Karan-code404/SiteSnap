@extends('layouts.app')

@section('title', 'SiteSnap — New Business Website')

@section('content')
    <div class="page-intro">
        <span class="eyebrow">Step 1 &middot; Business Inputs</span>
        <h1>Submit your business details</h1>
        <p class="lead" style="margin-bottom: 0;">
            Provide real business information, links, and files. SiteSnap builds strictly from confirmed sources without inventing facts.
        </p>
    </div>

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

    <form action="{{ route('businesses.store') }}" method="POST" enctype="multipart/form-data" class="js-loading-form" data-loading-text="Saving draft...">
        @csrf

        <div class="create-two-col">
            <div class="create-col-main">
                <section class="card">
                    <div class="section-header-with-icon">
                        <span class="section-icon-badge section-icon-sky" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                        </span>
                        <div>
                            <h2 class="form-section-title" style="margin-bottom: 0;">Basic Details</h2>
                            <p class="form-section-subtitle" style="margin-bottom: 0;">Core identity and verified notes about the business.</p>
                        </div>
                    </div>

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

                    <div class="form-group">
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

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="design_preference" class="form-label">Preferred Website Design &amp; Style (Optional)</label>
                        <textarea
                            id="design_preference"
                            name="design_preference"
                            class="form-control @error('design_preference') is-invalid @enderror"
                            style="min-height: 4.75rem;"
                            placeholder="e.g., Clean and minimal corporate look with sky blue accents, or warm and welcoming vibe for a local bakery..."
                        >{{ old('design_preference') }}</textarea>
                        <p class="form-hint">Guides copy tone, color theme, and layout style without inventing facts.</p>
                        @error('design_preference')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <section class="card">
                    <div class="section-header-with-icon">
                        <span class="section-icon-badge section-icon-indigo" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        </span>
                        <div>
                            <h2 class="form-section-title" style="margin-bottom: 0;">Online Links</h2>
                            <p class="form-section-subtitle" style="margin-bottom: 0;">Optional links to your Google profile or social pages.</p>
                        </div>
                    </div>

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
                </section>
            </div>

            <div class="create-col-files">
                <section class="card">
                    <div class="section-header-with-icon">
                        <span class="section-icon-badge section-icon-emerald" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </span>
                        <div>
                            <h2 class="form-section-title" style="margin-bottom: 0;">Files &amp; Photos</h2>
                            <p class="form-section-subtitle" style="margin-bottom: 0;">Drop brochures, menus, price lists, and real business photos.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="pdfs" class="form-label">Brochures / Business PDFs</label>
                        <div class="upload-dropzone" data-dropzone="pdfs">
                            <input
                                type="file"
                                id="pdfs"
                                name="pdfs[]"
                                class="dropzone-input"
                                accept=".pdf,application/pdf"
                                multiple
                                data-file-preview="pdfs-list"
                                data-pill-class="file-pill-pdf"
                            >
                            <div class="dropzone-prompt">
                                <span class="dropzone-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </span>
                                <div>
                                    <strong>Click to choose PDFs</strong> or drag and drop
                                    <span>PDF only &middot; max 10 MB each</span>
                                </div>
                            </div>
                        </div>
                        <ul id="pdfs-list" class="file-pill-list" aria-live="polite"></ul>
                        @if ($errors->has('pdfs') || $errors->has('pdfs.*'))
                            <p class="field-error">{{ $errors->first('pdfs') ?: $errors->first('pdfs.*') }}</p>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="price_lists" class="form-label">Price Lists / Menus</label>
                        <div class="upload-dropzone" data-dropzone="price_lists">
                            <input
                                type="file"
                                id="price_lists"
                                name="price_lists[]"
                                class="dropzone-input"
                                accept=".pdf,.txt,.csv,.jpg,.jpeg,.png"
                                multiple
                                data-file-preview="price-lists-list"
                                data-pill-class="file-pill-price"
                            >
                            <div class="dropzone-prompt">
                                <span class="dropzone-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </span>
                                <div>
                                    <strong>Click to choose menus</strong> or drag and drop
                                    <span>PDF, TXT, CSV, JPG, PNG &middot; max 10 MB</span>
                                </div>
                            </div>
                        </div>
                        <ul id="price-lists-list" class="file-pill-list" aria-live="polite"></ul>
                        @if ($errors->has('price_lists') || $errors->has('price_lists.*'))
                            <p class="field-error">{{ $errors->first('price_lists') ?: $errors->first('price_lists.*') }}</p>
                        @endif
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="photos" class="form-label">Business Photos</label>
                        <div class="upload-dropzone" data-dropzone="photos">
                            <input
                                type="file"
                                id="photos"
                                name="photos[]"
                                class="dropzone-input"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                multiple
                                data-file-preview="photos-list"
                                data-pill-class="file-pill-photo"
                            >
                            <div class="dropzone-prompt">
                                <span class="dropzone-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </span>
                                <div>
                                    <strong>Click to choose photos</strong> or drag and drop
                                    <span>JPG, PNG, WEBP &middot; max 5 MB each</span>
                                </div>
                            </div>
                        </div>
                        <ul id="photos-list" class="file-pill-list" aria-live="polite"></ul>
                        @if ($errors->has('photos') || $errors->has('photos.*'))
                            <p class="field-error">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
                        @endif
                    </div>
                </section>
            </div>
        </div>

        <div class="card submit-bar-card">
            <div class="actions-row" style="justify-content: space-between;">
                <span class="text-sm text-muted">Saved as a draft in MySQL before source extraction and AI verification.</span>
                <button type="submit" class="btn btn-primary">Save &amp; Continue to Review</button>
            </div>
        </div>
    </form>

    @if ($recentBusinesses->isNotEmpty())
        <section class="recent-section" aria-labelledby="recent-websites-heading">
            <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
                <h2 id="recent-websites-heading" style="margin-bottom: 0;">Recent Websites</h2>
                <a href="{{ route('businesses.index') }}" class="text-sm">View all</a>
            </div>
            <ul class="recent-list">
                @foreach ($recentBusinesses as $business)
                    <li class="recent-item">
                        <div class="recent-item-meta">
                            <strong>{{ $business->name }}</strong>
                            <span class="text-sm text-muted">{{ $business->city }}</span>
                            <span class="badge badge-sky">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
                            @if ($business->assets_count > 0)
                                <span class="text-xs text-muted">{{ $business->assets_count }} {{ Str::plural('file', $business->assets_count) }}</span>
                            @endif
                        </div>
                        <a href="{{ route('businesses.review', $business) }}" class="btn btn-secondary btn-sm">Open</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('.upload-dropzone').forEach(function (zone) {
                const input = zone.querySelector('.dropzone-input');
                if (!input) {
                    return;
                }

                const list = document.getElementById(input.dataset.filePreview);
                let accumulated = new DataTransfer();

                function fileKey(file) {
                    return [file.name, file.size, file.lastModified].join('::');
                }

                function syncInputFiles() {
                    try {
                        input.files = accumulated.files;
                    } catch (e) {
                        // Fallback if DataTransfer assignment is unsupported
                    }
                }

                function renderFilePills() {
                    if (!list) {
                        return;
                    }

                    list.innerHTML = '';

                    Array.from(accumulated.files).forEach(function (file, index) {
                        const pill = document.createElement('li');
                        pill.className = 'file-pill ' + (input.dataset.pillClass || '');

                        const nameSpan = document.createElement('span');
                        nameSpan.className = 'file-pill-name';
                        nameSpan.textContent = file.name;

                        const sizeSpan = document.createElement('span');
                        sizeSpan.className = 'file-pill-size';
                        const sizeKb = Math.max(1, Math.round(file.size / 1024));
                        sizeSpan.textContent = sizeKb >= 1024
                            ? (sizeKb / 1024).toFixed(1) + ' MB'
                            : sizeKb + ' KB';

                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'file-pill-remove';
                        removeBtn.setAttribute('aria-label', 'Remove ' + file.name);
                        removeBtn.innerHTML = '&times;';
                        removeBtn.addEventListener('click', function () {
                            const next = new DataTransfer();
                            Array.from(accumulated.files).forEach(function (existingFile, existingIndex) {
                                if (existingIndex !== index) {
                                    next.items.add(existingFile);
                                }
                            });
                            accumulated = next;
                            syncInputFiles();
                            renderFilePills();
                        });

                        pill.appendChild(nameSpan);
                        pill.appendChild(sizeSpan);
                        pill.appendChild(removeBtn);
                        list.appendChild(pill);
                    });
                }

                function addFiles(incomingFiles) {
                    const existingKeys = new Set(Array.from(accumulated.files).map(fileKey));

                    Array.from(incomingFiles || []).forEach(function (file) {
                        const key = fileKey(file);
                        if (!existingKeys.has(key)) {
                            accumulated.items.add(file);
                            existingKeys.add(key);
                        }
                    });

                    syncInputFiles();
                    renderFilePills();
                }

                input.addEventListener('change', function () {
                    if (input.files && input.files.length > 0) {
                        addFiles(input.files);
                    } else {
                        syncInputFiles();
                    }
                });

                ['dragenter', 'dragover'].forEach(function (eventName) {
                    zone.addEventListener(eventName, function (event) {
                        event.preventDefault();
                        zone.classList.add('is-dragover');
                    });
                });

                ['dragleave', 'drop'].forEach(function (eventName) {
                    zone.addEventListener(eventName, function (event) {
                        event.preventDefault();
                        zone.classList.remove('is-dragover');
                    });
                });

                zone.addEventListener('drop', function (event) {
                    const droppedFiles = event.dataTransfer && event.dataTransfer.files;
                    if (!droppedFiles || droppedFiles.length === 0) {
                        return;
                    }
                    addFiles(droppedFiles);
                });

                const form = input.closest('form');
                if (form) {
                    form.addEventListener('submit', syncInputFiles);
                }
            });
        })();
    </script>
@endpush
