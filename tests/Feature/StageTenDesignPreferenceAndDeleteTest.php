<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\User;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageTenDesignPreferenceAndDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_design_preference_persists_and_guides_ai_theme_and_layout_style(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-3.5-flash-lite');

        $user = User::factory()->create();
        $this->actingAs($user);

        $createPage = $this->get(route('home'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Preferred Website Design &amp; Style (Optional)', false);
        $createPage->assertSee('name="design_preference"', false);

        $storeResponse = $this->post(route('businesses.store'), [
            'name' => 'Artisan Bakery',
            'city' => 'Shimla',
            'notes' => 'Sourdough bread baked daily.',
            'design_preference' => 'Warm and welcoming editorial bakery vibe with amber tones.',
        ]);

        $business = Business::query()->where('user_id', $user->id)->firstOrFail();
        $storeResponse->assertRedirect(route('businesses.review', $business));
        $this->assertSame(
            'Warm and welcoming editorial bakery vibe with amber tones.',
            $business->raw_inputs['design_preference']
        );

        $business->update([
            'status' => Business::STATUS_READY,
            'verified_data' => [
                'business_name' => 'Artisan Bakery',
                'city' => 'Shimla',
                'description' => 'Sourdough bread baked daily.',
            ],
        ]);

        $capturedPayload = '';
        Http::fake(function (HttpRequest $request) use (&$capturedPayload) {
            $capturedPayload = $request->body();

            return Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'design' => [
                                    'theme_color' => 'amber',
                                    'layout_style' => 'editorial',
                                ],
                                'hero' => [
                                    'headline' => 'Artisan Bakery in Shimla',
                                    'subheadline' => 'Warm, freshly baked sourdough every morning.',
                                    'cta_text' => null,
                                ],
                                'about' => [
                                    'heading' => 'Our Craft',
                                    'story' => 'Sourdough bread baked daily.',
                                    'highlights' => [],
                                ],
                                'services' => [
                                    'heading' => 'Menu',
                                    'items' => [],
                                ],
                                'gallery' => [
                                    'heading' => 'Gallery',
                                    'caption' => null,
                                ],
                                'contact' => [
                                    'heading' => 'Contact',
                                    'phone' => null,
                                    'email' => null,
                                    'address' => null,
                                    'hours' => null,
                                    'social_links' => [],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200);
        });

        $this->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.editor', $business));

        $this->assertStringContainsString('Warm and welcoming editorial bakery vibe with amber tones.', $capturedPayload);

        $business->refresh();
        $this->assertSame('amber', $business->verified_data['theme_color']);
        $this->assertSame('editorial', $business->verified_data['layout_style']);

        $editorPage = $this->get(route('businesses.editor', $business));
        $editorPage->assertStatus(200);
        $editorPage->assertSee('data-theme="amber"', false);
        $editorPage->assertSee('data-layout="editorial"', false);
        $editorPage->assertSee('gen-layout-editorial');

        // Manual theme override is preserved across subsequent AI regenerations.
        $this->post(route('businesses.theme', $business), ['theme_color' => 'emerald'])
            ->assertRedirect(route('businesses.editor', $business));

        $this->post(route('businesses.generate', $business))
            ->assertRedirect(route('businesses.editor', $business));

        $business->refresh();
        $this->assertSame('emerald', $business->verified_data['theme_color']);
        $this->assertTrue($business->verified_data['theme_manual_override']);
    }

    public function test_delete_project_removes_business_relations_and_storage_directory(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($owner);

        $photo = UploadedFile::fake()->create('bread.jpg', 120, 'image/jpeg');
        $this->post(route('businesses.store'), [
            'name' => 'Delete Me Shop',
            'city' => 'Pune',
            'photos' => [$photo],
        ]);

        $business = Business::query()->where('user_id', $owner->id)->firstOrFail();
        $asset = BusinessAsset::query()->where('business_id', $business->id)->firstOrFail();

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => ['headline' => 'Delete Me Shop'],
            'sort_order' => 1,
        ]);

        Storage::disk('public')->assertExists($asset->file_path);

        // Another user cannot delete this project.
        $this->actingAs($otherUser)
            ->delete(route('businesses.destroy', $business))
            ->assertForbidden();

        $this->assertDatabaseHas('businesses', ['id' => $business->id]);

        // Owner deletes project cleanly.
        $dashboard = $this->actingAs($owner)->get(route('businesses.index'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Delete');

        $deleteResponse = $this->actingAs($owner)->delete(route('businesses.destroy', $business));
        $deleteResponse->assertRedirect(route('businesses.index'));
        $deleteResponse->assertSessionHas('status', 'Website deleted successfully.');

        $this->assertDatabaseMissing('businesses', ['id' => $business->id]);
        $this->assertDatabaseMissing('business_assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('website_sections', ['business_id' => $business->id]);
        Storage::disk('public')->assertMissing($asset->file_path);
        $this->assertFalse(Storage::disk('public')->exists("businesses/{$business->id}"));
    }
}
