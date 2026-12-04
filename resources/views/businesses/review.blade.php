@extends('layouts.app')

@section('title', $business->name . ' — Review Submission | SiteSnap')

@section('nav')
    <a href="{{ route('home') }}" class="btn btn-secondary">New Business</a>
@endsection

@section('content')
    @if (session('status'))
        <div class="alert-status" role="status">
            {{ session('status') }}
        </div>
    @endif

    @php
        $rawInputs = $business->raw_inputs ?? [];
        $googleUrl = $rawInputs['google_business_url'] ?? null;
        $socialLinks = $rawInputs['social_links'] ?? [];
        $notes = $rawInputs['notes'] ?? null;

        $pdfs = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PDF);
        $priceLists = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PRICE_LIST);
        $photos = $business->assets->where('type', \App\Models\BusinessAsset::TYPE_PHOTO);
    @endphp

    <section class="card">
        <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.75rem;">
            <span class="eyebrow" style="margin-bottom: 0;">Draft Review</span>
            <span class="badge">{{ str_replace('_', ' ', ucfirst($business->status)) }}</span>
        </div>

        <h1>{{ $business->name }}</h1>
        <p class="lead">
            {{ $business->city }} &middot; Slug: <code>{{ $business->slug }}</code>
        </p>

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

        <h2>Uploaded Files</h2>
        @if ($pdfs->isEmpty() && $priceLists->isEmpty())
            <p class="text-sm text-muted">No PDFs or price lists uploaded.</p>
        @else
            <ul class="asset-list" style="margin-bottom: 1.5rem;">
                @foreach ($pdfs as $asset)
                    <li class="asset-item">
                        <span>{{ $asset->original_name }}</span>
                        <span class="badge">PDF</span>
                    </li>
                @endforeach

                @foreach ($priceLists as $asset)
                    <li class="asset-item">
                        <span>{{ $asset->original_name }}</span>
                        <span class="badge">Price List</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <h2 style="margin-top: 1.5rem;">Uploaded Photos</h2>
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

        <div class="actions-row">
            <button type="button" class="btn btn-primary" disabled title="Available in Stage 3">
                Analyze &amp; Build
            </button>
            <span class="text-sm text-muted">AI extraction and verification will run here in Stage 3.</span>
        </div>
    </section>
@endsection
