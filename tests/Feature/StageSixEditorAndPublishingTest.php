<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StageSixEditorAndPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_section_edits_persist_and_enforce_business_ownership(): void
    {
        $business = Business::factory()->create([
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'status' => Business::STATUS_READY,
        ]);

        $hero = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => ['headline' => 'Old Headline', 'subheadline' => 'Old sub', 'cta_text' => 'Call'],
            'sort_order' => 1,
        ]);

        $services = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_SERVICES,
            'title' => 'Services',
            'content' => ['heading' => 'Services', 'items' => [['name' => 'Jalebi', 'price' => 'Rs 200/kg', 'description' => null]]],
            'sort_order' => 3,
        ]);

        $otherBusiness = Business::factory()->create();

        $this->actingAs($business->user);

        // Cross-business edit is blocked with 403.
        $this->patch(route('businesses.sections.update', [$otherBusiness, $hero]), [
            'headline' => 'Hijacked',
        ])->assertForbidden();

        $heroResponse = $this->patch(route('businesses.sections.update', [$business, $hero]), [
            'headline' => 'Sharma Sweets — Authentic Mithai',
            'subheadline' => 'Handcrafted fresh every morning in Ambala.',
            'cta_text' => 'View Menu',
        ]);
        $heroResponse->assertRedirect(route('businesses.editor', $business));

        $servicesResponse = $this->patch(route('businesses.sections.update', [$business, $services]), [
            'heading' => 'Specialties',
            'items' => [
                ['name' => 'Kaju Katli', 'price' => 'Rs 850/kg', 'description' => 'Pure cashew fudge'],
                ['name' => 'Gulab Jamun', 'price' => '', 'description' => 'Served warm'],
            ],
        ]);
        $servicesResponse->assertRedirect(route('businesses.editor', $business));

        $hero->refresh();
        $services->refresh();

        $this->assertSame('Sharma Sweets — Authentic Mithai', $hero->content['headline']);
        $this->assertSame('View Menu', $hero->content['cta_text']);
        $this->assertSame('Specialties', $services->title);
        $this->assertCount(2, $services->content['items']);
        $this->assertSame('Kaju Katli', $services->content['items'][0]['name']);
        $this->assertNull($services->content['items'][1]['price']);
    }

    public function test_single_section_ai_regeneration_updates_only_target_section_and_enforces_golden_rule(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');

        $business = Business::factory()->create([
            'name' => 'Clear Cafe',
            'city' => 'Pune',
            'slug' => 'clear-cafe-pune',
            'status' => Business::STATUS_READY,
            'verified_data' => [
                'business_name' => 'Clear Cafe',
                'city' => 'Pune',
                'tagline' => 'Single-origin coffee in Pune',
                'description' => 'Neighborhood espresso bar.',
                'phone' => '+91-9000000000',
                'email' => null,
                'address' => 'FC Road, Pune',
                'hours' => '8 AM - 9 PM',
                'services' => [],
                'social_links' => [],
            ],
        ]);

        $hero = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => ['headline' => 'Clear Cafe', 'subheadline' => 'Long subheadline here.', 'cta_text' => 'Visit'],
            'sort_order' => 1,
        ]);

        $about = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_ABOUT,
            'title' => 'About Us',
            'content' => ['heading' => 'About Us', 'story' => 'Original untouched story.', 'highlights' => []],
            'sort_order' => 2,
        ]);

        $capturedBody = '';
        Http::fake(function (HttpRequest $request) use (&$capturedBody) {
            $capturedBody = $request->body();

            return Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'headline' => 'Clear Cafe, Pune',
                                'subheadline' => 'Fresh espresso daily.',
                                'cta_text' => 'Find Us',
                            ]),
                        ]],
                    ],
                ]],
            ], 200);
        });

        $response = $this->actingAs($business->user)->post(route('businesses.sections.regenerate', [$business, $hero]), [
            'instruction' => 'make it shorter',
        ]);

        $response->assertRedirect(route('businesses.editor', $business));
        $this->assertStringContainsString('make it shorter', $capturedBody);
        $this->assertStringContainsString('Single-origin coffee in Pune', $capturedBody);

        $hero->refresh();
        $about->refresh();

        $this->assertSame('Clear Cafe, Pune', $hero->content['headline']);
        $this->assertSame('Fresh espresso daily.', $hero->content['subheadline']);
        $this->assertSame('Original untouched story.', $about->content['story']);
    }

    public function test_publish_unpublish_and_standalone_public_site_route(): void
    {
        $existingOther = Business::factory()->create([
            'slug' => 'taken-slug',
        ]);

        $business = Business::factory()->create([
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'status' => Business::STATUS_READY,
            'is_published' => false,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => [
                'headline' => 'Sharma Sweets Ambala',
                'subheadline' => 'Fresh traditional mithai.',
                'cta_text' => 'Contact Us',
            ],
            'sort_order' => 1,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_CONTACT,
            'title' => 'Contact',
            'content' => [
                'heading' => 'Visit Us',
                'phone' => '+91-9876543210',
                'email' => null,
                'address' => 'Ambala Cantt',
                'hours' => null,
                'social_links' => [],
            ],
            'sort_order' => 5,
        ]);

        // Unpublished site returns 404.
        $this->get('/site/sharma-sweets-ambala')->assertNotFound();

        $this->actingAs($business->user);

        // Duplicate slug is rejected cleanly.
        $this->post(route('businesses.publish', $business), [
            'slug' => $existingOther->slug,
        ])->assertSessionHasErrors('slug');

        // Publish with custom slug.
        $publishResponse = $this->post(route('businesses.publish', $business), [
            'slug' => 'sharma-sweets-official',
        ]);
        $publishResponse->assertRedirect(route('businesses.editor', $business));

        $business->refresh();
        $this->assertTrue($business->is_published);
        $this->assertSame(Business::STATUS_PUBLISHED, $business->status);
        $this->assertSame('sharma-sweets-official', $business->slug);

        // Editor shows live URL banner and Copy Link button.
        $editorPage = $this->get(route('businesses.editor', $business));
        $editorPage->assertStatus(200);
        $editorPage->assertSee('/site/sharma-sweets-official');
        $editorPage->assertSee('Copy Link');
        $editorPage->assertSee('Unpublish');

        // Directory shows Published badge, Editor link, and View Live link.
        $directoryPage = $this->get(route('businesses.index'));
        $directoryPage->assertStatus(200);
        $directoryPage->assertSee('Published');
        $directoryPage->assertSee('Editor');
        $directoryPage->assertSee('View Live');

        // Public standalone URL renders website without editor chrome or sidebar.
        $publicPage = $this->get('/site/sharma-sweets-official');
        $publicPage->assertStatus(200);
        $publicPage->assertSee('Sharma Sweets Ambala');
        $publicPage->assertSee('+91-9876543210');
        $publicPage->assertDontSee('app-sidebar');
        $publicPage->assertDontSee('Regenerate Full Site');
        $publicPage->assertDontSee('section-control-bar');

        // Unpublish restores ready status and takes public URL offline.
        $unpublishResponse = $this->post(route('businesses.unpublish', $business));
        $unpublishResponse->assertRedirect(route('businesses.editor', $business));

        $business->refresh();
        $this->assertFalse($business->is_published);
        $this->assertSame(Business::STATUS_READY, $business->status);
        $this->get('/site/sharma-sweets-official')->assertNotFound();
    }
}
