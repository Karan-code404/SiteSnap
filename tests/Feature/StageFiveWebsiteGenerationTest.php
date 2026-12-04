<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StageFiveWebsiteGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_route_persists_five_sections_enforces_golden_rule_and_renders_editor(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');

        $business = Business::factory()->create([
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'status' => Business::STATUS_READY,
            'raw_inputs' => [
                'notes' => 'UNVERIFIED_SECRET_NOTE_DO_NOT_SEND',
            ],
            'verified_data' => [
                'business_name' => 'Sharma Sweets',
                'city' => 'Ambala',
                'tagline' => 'Fresh Indian sweets since 1978',
                'description' => 'Handcrafted mithai in Ambala Cantt.',
                'phone' => '+91-9876543210',
                'email' => null,
                'address' => '12 Nicholson Road, Ambala Cantt',
                'hours' => '8 AM - 9 PM',
                'services' => [
                    ['name' => 'Kaju Katli', 'price' => 'Rs 850/kg', 'description' => null],
                    ['name' => 'Besan Ladoo', 'price' => null, 'description' => 'Made with desi ghee'],
                ],
                'social_links' => ['https://instagram.com/sharmasweets'],
            ],
        ]);

        BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PHOTO,
            'file_path' => "businesses/{$business->id}/photo/shop.jpg",
            'original_name' => 'shop.jpg',
        ]);

        // Pre-existing section should be replaced cleanly upon regeneration.
        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Old Hero',
            'content' => ['headline' => 'Old Headline'],
            'sort_order' => 1,
        ]);

        $generatedJson = <<<'JSON'
```json
{
  "hero": {
    "headline": "Sharma Sweets — Ambala",
    "subheadline": "Fresh Indian sweets since 1978",
    "cta_text": "Visit Us"
  },
  "about": {
    "heading": "Our Story",
    "story": "Handcrafted mithai in Ambala Cantt.",
    "highlights": ["Fresh Indian sweets since 1978", "Located in Ambala Cantt"]
  },
  "services": {
    "heading": "Mithai Menu",
    "items": [
      {"name": "Kaju Katli", "price": "Rs 9999/kg", "description": null},
      {"name": "Besan Ladoo", "price": null, "description": "Made with desi ghee"},
      {"name": "Invented Item", "price": "Rs 500", "description": "Should be stripped"}
    ]
  },
  "gallery": {
    "heading": "Inside Our Shop",
    "caption": "Photos from Sharma Sweets."
  },
  "contact": {
    "heading": "Visit & Contact",
    "phone": "+91-0000000000",
    "email": "fake-invented@example.com",
    "address": "12 Nicholson Road, Ambala Cantt",
    "hours": "8 AM - 9 PM",
    "social_links": ["https://instagram.com/sharmasweets"]
  }
}
```
JSON;

        $capturedPayload = '';

        Http::fake(function (HttpRequest $request) use (&$capturedPayload, $generatedJson) {
            $capturedPayload = $request->body();

            return Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => $generatedJson]],
                    ],
                ]],
            ], 200);
        });

        $response = $this->actingAs($business->user)->post(route('businesses.generate', $business));
        $response->assertRedirect(route('businesses.editor', $business));

        // Ensure raw unverified notes were NOT sent; only verified facts + photos were sent.
        $this->assertStringNotContainsString('UNVERIFIED_SECRET_NOTE_DO_NOT_SEND', $capturedPayload);
        $this->assertStringContainsString('Handcrafted mithai in Ambala Cantt.', $capturedPayload);
        $this->assertStringContainsString('shop.jpg', $capturedPayload);

        $business->refresh();
        $sections = $business->sections()->get();

        $this->assertCount(5, $sections);
        $this->assertSame([1, 2, 3, 4, 5], $sections->pluck('sort_order')->all());
        $this->assertSame(['hero', 'about', 'services', 'gallery', 'contact'], $sections->pluck('section_key')->all());

        $byKey = $sections->keyBy('section_key');

        // Verified contact & service prices override any hallucinated values from Gemini.
        $this->assertSame('+91-9876543210', $byKey['contact']->content['phone']);
        $this->assertNull($byKey['contact']->content['email']);
        $this->assertCount(2, $byKey['services']->content['items']);
        $this->assertSame('Rs 850/kg', $byKey['services']->content['items'][0]['price']);
        $this->assertNull($byKey['services']->content['items'][1]['price']);

        $editorResponse = $this->get(route('businesses.editor', $business));
        $editorResponse->assertStatus(200);
        $editorResponse->assertSee('Regenerate Full Site');
        $editorResponse->assertSee('Edit');
        $editorResponse->assertSee('Regenerate with AI');
        $editorResponse->assertSee('Publish Website');
        $editorResponse->assertSee('Sharma Sweets — Ambala');
        $editorResponse->assertSee('Mithai Menu');
        $editorResponse->assertSee('Rs 850/kg');
        $editorResponse->assertSee('Inside Our Shop');
        $editorResponse->assertSee('shop.jpg');
        $editorResponse->assertDontSee('fake-invented@example.com');
        $editorResponse->assertDontSee('Invented Item');
    }

    public function test_preview_gracefully_omits_empty_gallery_services_hours_and_email(): void
    {
        $business = Business::factory()->create([
            'name' => 'Minimal Studio',
            'city' => 'Pune',
            'slug' => 'minimal-studio-pune',
            'status' => Business::STATUS_READY,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => [
                'headline' => 'Minimal Studio',
                'subheadline' => 'Design consultancy in Pune.',
                'cta_text' => 'Contact Us',
            ],
            'sort_order' => 1,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_ABOUT,
            'title' => 'About',
            'content' => [
                'heading' => 'About Us',
                'story' => null,
                'highlights' => [],
            ],
            'sort_order' => 2,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_SERVICES,
            'title' => 'Services',
            'content' => [
                'heading' => 'Services',
                'items' => [],
            ],
            'sort_order' => 3,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_GALLERY,
            'title' => 'Gallery',
            'content' => [
                'heading' => 'Photo Gallery',
                'caption' => 'Our studio.',
            ],
            'sort_order' => 4,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_CONTACT,
            'title' => 'Contact',
            'content' => [
                'heading' => 'Contact',
                'phone' => '+91-9000000000',
                'email' => null,
                'address' => null,
                'hours' => null,
                'social_links' => [],
            ],
            'sort_order' => 5,
        ]);

        $response = $this->actingAs($business->user)->get(route('businesses.editor', $business));

        $response->assertStatus(200);
        $response->assertSee('Minimal Studio');
        $response->assertSee('+91-9000000000');
        $response->assertDontSee('id="about"', false);
        $response->assertDontSee('id="services"', false);
        $response->assertDontSee('id="gallery"', false);
        $response->assertDontSee('mailto:');

        $business->update(['is_published' => true, 'status' => Business::STATUS_PUBLISHED]);
        $publicResponse = $this->get(route('site.public', $business->slug));
        $publicResponse->assertStatus(200);
        $publicResponse->assertDontSee('Photo Gallery');
        $publicResponse->assertDontSee('id="gallery"', false);
        $publicResponse->assertDontSee('Opening Hours');
        $publicResponse->assertDontSee('mailto:');
    }

    public function test_generate_handles_missing_api_key_gracefully(): void
    {
        Config::set('services.gemini.api_key', '');

        $business = Business::factory()->create([
            'status' => Business::STATUS_READY,
        ]);

        $response = $this->actingAs($business->user)->post(route('businesses.generate', $business));

        $response->assertRedirect(route('businesses.verify', $business));
        $response->assertSessionHas('error');
    }
}
