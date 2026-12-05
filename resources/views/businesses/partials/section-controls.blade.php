@php
    $sectionId = $section->id;
    $sectionKey = $section->section_key;
    $content = is_array($section->content) ? $section->content : [];
    $labelMap = [
        \App\Models\WebsiteSection::SECTION_HERO => 'Hero',
        \App\Models\WebsiteSection::SECTION_ABOUT => 'About',
        \App\Models\WebsiteSection::SECTION_SERVICES => 'Services',
        \App\Models\WebsiteSection::SECTION_GALLERY => 'Gallery',
        \App\Models\WebsiteSection::SECTION_CONTACT => 'Contact',
    ];
    $sectionLabel = $labelMap[$sectionKey] ?? ucfirst($sectionKey);
@endphp

<div class="section-control-wrap" data-section-id="{{ $sectionId }}">
    <div class="section-control-bar">
        <div class="section-control-label">
            <span class="badge">{{ $sectionLabel }}</span>
            <span class="text-xs text-muted">{{ $section->title }}</span>
        </div>

        <div class="section-control-actions">
            <button
                type="button"
                class="btn btn-secondary btn-xs js-toggle-panel"
                data-target="edit-panel-{{ $sectionId }}"
                data-sibling="regen-panel-{{ $sectionId }}"
            >
                Edit
            </button>
            <button
                type="button"
                class="btn btn-secondary btn-xs js-toggle-panel"
                data-target="regen-panel-{{ $sectionId }}"
                data-sibling="edit-panel-{{ $sectionId }}"
            >
                Regenerate
            </button>
        </div>
    </div>

    <div id="regen-panel-{{ $sectionId }}" class="section-inline-panel" hidden>
        <form
            action="{{ route('businesses.sections.regenerate', [$business, $section]) }}"
            method="POST"
            class="js-regen-section-form"
        >
            @csrf
            <div class="regen-inline-row">
                <input
                    type="text"
                    name="instruction"
                    class="form-control"
                    placeholder="Optional tone/note, e.g., shorter or more formal"
                >
                <button type="submit" class="btn btn-ai btn-sm js-regen-section-btn">
                    @include('partials.sparkle-icon')
                    <span>Regenerate with AI</span>
                </button>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm js-close-panel"
                    data-target="regen-panel-{{ $sectionId }}"
                >
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <div id="edit-panel-{{ $sectionId }}" class="section-inline-panel" hidden>
        <form action="{{ route('businesses.sections.update', [$business, $section]) }}" method="POST">
            @csrf
            @method('PATCH')

            @if ($sectionKey === \App\Models\WebsiteSection::SECTION_HERO)
                <div class="form-group">
                    <label class="form-label" for="hero-headline-{{ $sectionId }}">Headline</label>
                    <input
                        type="text"
                        id="hero-headline-{{ $sectionId }}"
                        name="headline"
                        class="form-control"
                        value="{{ $content['headline'] ?? $business->name }}"
                        required
                    >
                </div>
                <div class="form-group">
                    <label class="form-label" for="hero-sub-{{ $sectionId }}">Subheadline</label>
                    <textarea
                        id="hero-sub-{{ $sectionId }}"
                        name="subheadline"
                        class="form-control"
                        style="min-height: 4.5rem;"
                    >{{ $content['subheadline'] ?? '' }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="hero-cta-{{ $sectionId }}">Button Text (optional)</label>
                    <input
                        type="text"
                        id="hero-cta-{{ $sectionId }}"
                        name="cta_text"
                        class="form-control"
                        value="{{ $content['cta_text'] ?? '' }}"
                        placeholder="e.g. Contact Us"
                    >
                </div>
            @elseif ($sectionKey === \App\Models\WebsiteSection::SECTION_ABOUT)
                <div class="form-group">
                    <label class="form-label" for="about-heading-{{ $sectionId }}">Heading</label>
                    <input
                        type="text"
                        id="about-heading-{{ $sectionId }}"
                        name="heading"
                        class="form-control"
                        value="{{ $content['heading'] ?? $section->title }}"
                        required
                    >
                </div>
                <div class="form-group">
                    <label class="form-label" for="about-story-{{ $sectionId }}">Story</label>
                    <textarea
                        id="about-story-{{ $sectionId }}"
                        name="story"
                        class="form-control"
                    >{{ $content['story'] ?? '' }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="about-highlights-{{ $sectionId }}">Highlights (one per line)</label>
                    <textarea
                        id="about-highlights-{{ $sectionId }}"
                        name="highlights_text"
                        class="form-control"
                        style="min-height: 4.5rem;"
                    >{{ implode("\n", $content['highlights'] ?? []) }}</textarea>
                </div>
            @elseif ($sectionKey === \App\Models\WebsiteSection::SECTION_SERVICES)
                <div class="form-group">
                    <label class="form-label" for="services-heading-{{ $sectionId }}">Heading</label>
                    <input
                        type="text"
                        id="services-heading-{{ $sectionId }}"
                        name="heading"
                        class="form-control"
                        value="{{ $content['heading'] ?? $section->title }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <div class="actions-row" style="justify-content: space-between; margin-bottom: 0.5rem;">
                        <label class="form-label" style="margin-bottom: 0;">Service / Menu Items</label>
                        <button
                            type="button"
                            class="btn btn-secondary btn-xs js-add-service-row"
                            data-container="services-rows-{{ $sectionId }}"
                        >
                            + Add Item
                        </button>
                    </div>

                    <div id="services-rows-{{ $sectionId }}" class="service-edit-list">
                        @foreach ($content['items'] ?? [] as $idx => $item)
                            <div class="service-edit-row">
                                <input
                                    type="text"
                                    name="items[{{ $idx }}][name]"
                                    class="form-control"
                                    value="{{ $item['name'] ?? '' }}"
                                    placeholder="Item / service name"
                                    required
                                >
                                <input
                                    type="text"
                                    name="items[{{ $idx }}][price]"
                                    class="form-control"
                                    value="{{ $item['price'] ?? '' }}"
                                    placeholder="Price (optional)"
                                >
                                <input
                                    type="text"
                                    name="items[{{ $idx }}][description]"
                                    class="form-control"
                                    value="{{ $item['description'] ?? '' }}"
                                    placeholder="Description (optional)"
                                >
                                <button type="button" class="btn btn-secondary btn-xs js-remove-service-row">
                                    Remove
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($sectionKey === \App\Models\WebsiteSection::SECTION_GALLERY)
                <div class="form-group">
                    <label class="form-label" for="gallery-heading-{{ $sectionId }}">Heading</label>
                    <input
                        type="text"
                        id="gallery-heading-{{ $sectionId }}"
                        name="heading"
                        class="form-control"
                        value="{{ $content['heading'] ?? $section->title }}"
                        required
                    >
                </div>
                <div class="form-group">
                    <label class="form-label" for="gallery-caption-{{ $sectionId }}">Caption</label>
                    <textarea
                        id="gallery-caption-{{ $sectionId }}"
                        name="caption"
                        class="form-control"
                        style="min-height: 4.5rem;"
                    >{{ $content['caption'] ?? '' }}</textarea>
                </div>
            @else
                <div class="form-group">
                    <label class="form-label" for="contact-heading-{{ $sectionId }}">Heading</label>
                    <input
                        type="text"
                        id="contact-heading-{{ $sectionId }}"
                        name="heading"
                        class="form-control"
                        value="{{ $content['heading'] ?? $section->title }}"
                        required
                    >
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="contact-phone-{{ $sectionId }}">Phone</label>
                        <input
                            type="text"
                            id="contact-phone-{{ $sectionId }}"
                            name="phone"
                            class="form-control"
                            value="{{ $content['phone'] ?? '' }}"
                        >
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="contact-email-{{ $sectionId }}">Email</label>
                        <input
                            type="email"
                            id="contact-email-{{ $sectionId }}"
                            name="email"
                            class="form-control"
                            value="{{ $content['email'] ?? '' }}"
                        >
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="contact-address-{{ $sectionId }}">Address</label>
                        <input
                            type="text"
                            id="contact-address-{{ $sectionId }}"
                            name="address"
                            class="form-control"
                            value="{{ $content['address'] ?? '' }}"
                        >
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="contact-hours-{{ $sectionId }}">Opening Hours</label>
                        <input
                            type="text"
                            id="contact-hours-{{ $sectionId }}"
                            name="hours"
                            class="form-control"
                            value="{{ $content['hours'] ?? '' }}"
                        >
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="contact-socials-{{ $sectionId }}">Social Links (one URL per line)</label>
                    <textarea
                        id="contact-socials-{{ $sectionId }}"
                        name="social_links_text"
                        class="form-control"
                        style="min-height: 4.5rem;"
                    >{{ implode("\n", $content['social_links'] ?? []) }}</textarea>
                </div>
            @endif

            <div class="actions-row">
                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm js-close-panel"
                    data-target="edit-panel-{{ $sectionId }}"
                >
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>
