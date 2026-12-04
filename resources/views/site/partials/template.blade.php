@php
    $byKey = $sections instanceof \Illuminate\Support\Collection
        ? $sections->keyBy('section_key')
        : collect($sections)->keyBy('section_key');

    $isEditable = ! empty($editable);

    $heroSection = $byKey->get(\App\Models\WebsiteSection::SECTION_HERO);
    $aboutSection = $byKey->get(\App\Models\WebsiteSection::SECTION_ABOUT);
    $servicesSection = $byKey->get(\App\Models\WebsiteSection::SECTION_SERVICES);
    $gallerySection = $byKey->get(\App\Models\WebsiteSection::SECTION_GALLERY);
    $contactSection = $byKey->get(\App\Models\WebsiteSection::SECTION_CONTACT);

    $hero = $heroSection?->content ?? [];
    $about = $aboutSection?->content ?? [];
    $services = $servicesSection?->content ?? [];
    $gallery = $gallerySection?->content ?? [];
    $contact = $contactSection?->content ?? [];

    $aboutHighlights = array_values(array_filter($about['highlights'] ?? [], fn ($item) => is_string($item) && trim($item) !== ''));
    $hasAbout = ! empty($about['story']) || ! empty($aboutHighlights);

    $serviceItems = array_values(array_filter($services['items'] ?? [], fn ($item) => is_array($item) && ! empty($item['name'])));
    $hasServices = ! empty($serviceItems);

    $galleryPhotos = $photos ?? collect();
    $hasGallery = $galleryPhotos->isNotEmpty();

    $contactSocials = array_values(array_filter($contact['social_links'] ?? [], fn ($link) => is_string($link) && trim($link) !== ''));
    $hasContact = ! empty($contact['phone'])
        || ! empty($contact['email'])
        || ! empty($contact['address'])
        || ! empty($contact['hours'])
        || ! empty($contactSocials);

    $ctaTarget = $hasContact ? '#contact' : ($hasServices ? '#services' : null);
@endphp

<div class="gen-site">
    <header class="gen-nav">
        <div class="gen-container gen-nav-inner">
            <div class="gen-brand">
                <span class="gen-brand-name">{{ $business->name }}</span>
                @if (! empty($business->city))
                    <span class="gen-brand-city">{{ $business->city }}</span>
                @endif
            </div>

            @if ($hasAbout || $hasServices || $hasGallery || $hasContact)
                <nav class="gen-nav-links" aria-label="Business website sections">
                    @if ($hasAbout)
                        <a href="#about">About</a>
                    @endif
                    @if ($hasServices)
                        <a href="#services">Services</a>
                    @endif
                    @if ($hasGallery)
                        <a href="#gallery">Gallery</a>
                    @endif
                    @if ($hasContact)
                        <a href="#contact">Contact</a>
                    @endif
                </nav>
            @endif
        </div>
    </header>

    @if ($isEditable && $heroSection)
        @include('businesses.partials.section-controls', ['business' => $business, 'section' => $heroSection])
    @endif
    <section class="gen-band gen-hero">
        <div class="gen-container">
            @if (! empty($business->city))
                <span class="eyebrow">{{ $business->city }}</span>
            @endif
            <h1>{{ $hero['headline'] ?? $business->name }}</h1>
            @if (! empty($hero['subheadline']))
                <p class="gen-hero-sub">{{ $hero['subheadline'] }}</p>
            @endif
            @if (! empty($hero['cta_text']) && $ctaTarget !== null)
                <a href="{{ $ctaTarget }}" class="btn btn-primary">{{ $hero['cta_text'] }}</a>
            @endif
        </div>
    </section>

    @if ($isEditable && $aboutSection)
        @include('businesses.partials.section-controls', ['business' => $business, 'section' => $aboutSection])
    @endif
    @if ($hasAbout)
        <section id="about" class="gen-band gen-band-alt">
            <div class="gen-container">
                <h2 class="gen-section-heading">{{ $about['heading'] ?? 'About Us' }}</h2>
                @if (! empty($about['story']))
                    <p class="gen-story">{{ $about['story'] }}</p>
                @endif
                @if (! empty($aboutHighlights))
                    <ul class="gen-highlights">
                        @foreach ($aboutHighlights as $highlight)
                            <li>{{ $highlight }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @elseif ($isEditable && $aboutSection)
        <div class="editor-section-empty-note">About section is currently hidden on the live site because no story or highlights are set.</div>
    @endif

    @if ($isEditable && $servicesSection)
        @include('businesses.partials.section-controls', ['business' => $business, 'section' => $servicesSection])
    @endif
    @if ($hasServices)
        <section id="services" class="gen-band {{ $hasAbout ? '' : 'gen-band-alt' }}">
            <div class="gen-container">
                <h2 class="gen-section-heading">{{ $services['heading'] ?? 'Services & Offerings' }}</h2>
                <div class="gen-services-grid">
                    @foreach ($serviceItems as $item)
                        <article class="gen-service-card">
                            <div class="gen-service-top">
                                <span class="gen-service-name">{{ $item['name'] }}</span>
                                @if (! empty($item['price']))
                                    <span class="badge badge-sky">{{ $item['price'] }}</span>
                                @endif
                            </div>
                            @if (! empty($item['description']))
                                <p class="gen-service-desc">{{ $item['description'] }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @elseif ($isEditable && $servicesSection)
        <div class="editor-section-empty-note">Services section is currently hidden on the live site because no service items are listed.</div>
    @endif

    @if ($isEditable && $gallerySection)
        @include('businesses.partials.section-controls', ['business' => $business, 'section' => $gallerySection])
    @endif
    @if ($hasGallery)
        <section id="gallery" class="gen-band gen-band-alt">
            <div class="gen-container">
                <h2 class="gen-section-heading">{{ $gallery['heading'] ?? 'Photo Gallery' }}</h2>
                @if (! empty($gallery['caption']))
                    <p class="text-sm text-muted" style="margin-bottom: 1.25rem;">{{ $gallery['caption'] }}</p>
                @endif
                <div class="photo-grid">
                    @foreach ($galleryPhotos as $photo)
                        <figure class="photo-card" style="margin: 0;">
                            <img
                                src="{{ asset('storage/' . $photo->file_path) }}"
                                alt="{{ $photo->original_name }}"
                                class="photo-thumb"
                            >
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @elseif ($isEditable && $gallerySection)
        <div class="editor-section-empty-note">Gallery section is hidden on the live site because no photos were uploaded.</div>
    @endif

    @if ($isEditable && $contactSection)
        @include('businesses.partials.section-controls', ['business' => $business, 'section' => $contactSection])
    @endif
    @if ($hasContact)
        <section id="contact" class="gen-band">
            <div class="gen-container">
                <h2 class="gen-section-heading">{{ $contact['heading'] ?? 'Contact & Hours' }}</h2>
                <div class="gen-contact-grid">
                    @if (! empty($contact['phone']))
                        <div class="gen-contact-card">
                            <div class="meta-label">Phone</div>
                            <div class="meta-value">{{ $contact['phone'] }}</div>
                        </div>
                    @endif

                    @if (! empty($contact['email']))
                        <div class="gen-contact-card">
                            <div class="meta-label">Email</div>
                            <div class="meta-value">
                                <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                            </div>
                        </div>
                    @endif

                    @if (! empty($contact['address']))
                        <div class="gen-contact-card">
                            <div class="meta-label">Address</div>
                            <div class="meta-value">{{ $contact['address'] }}</div>
                        </div>
                    @endif

                    @if (! empty($contact['hours']))
                        <div class="gen-contact-card">
                            <div class="meta-label">Opening Hours</div>
                            <div class="meta-value">{{ $contact['hours'] }}</div>
                        </div>
                    @endif

                    @if (! empty($contactSocials))
                        <div class="gen-contact-card" style="grid-column: 1 / -1;">
                            <div class="meta-label">Social &amp; Links</div>
                            <ul style="margin: 0; padding-left: 1.125rem;">
                                @foreach ($contactSocials as $social)
                                    <li>
                                        <a href="{{ $social }}" target="_blank" rel="noopener noreferrer">{{ $social }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @elseif ($isEditable && $contactSection)
        <div class="editor-section-empty-note">Contact section is hidden on the live site because no contact details are set.</div>
    @endif

    <footer class="gen-footer">
        <div class="gen-container gen-footer-inner">
            <span>{{ $business->name }}@if (! empty($business->city)) &middot; {{ $business->city }}@endif</span>
            <span>Built with SiteSnap</span>
        </div>
    </footer>
</div>
