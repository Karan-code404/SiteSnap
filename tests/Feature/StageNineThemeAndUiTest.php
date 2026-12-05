<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageNineThemeAndUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_theme_picker_persists_color_and_applies_to_editor_and_public_site(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = Business::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Emerald Cafe',
            'city' => 'Pune',
            'slug' => 'emerald-cafe-pune',
            'status' => Business::STATUS_PUBLISHED,
            'is_published' => true,
            'verified_data' => [
                'business_name' => 'Emerald Cafe',
                'city' => 'Pune',
            ],
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => ['headline' => 'Emerald Cafe', 'subheadline' => 'Fresh coffee.', 'cta_text' => 'Visit'],
            'sort_order' => 1,
        ]);

        // Cross-user theme update is forbidden.
        $this->actingAs($otherUser)
            ->post(route('businesses.theme', $business), ['theme_color' => 'emerald'])
            ->assertForbidden();

        $this->actingAs($owner);

        // Invalid theme value fails validation.
        $this->post(route('businesses.theme', $business), ['theme_color' => 'neon-pink'])
            ->assertSessionHasErrors('theme_color');

        // Valid theme selection persists in verified_data.
        $response = $this->post(route('businesses.theme', $business), ['theme_color' => 'emerald']);
        $response->assertRedirect(route('businesses.editor', $business));

        $business->refresh();
        $this->assertSame('emerald', $business->verified_data['theme_color']);

        // Editor renders all 5 swatches and applies Forest Emerald CSS vars.
        $editorPage = $this->get(route('businesses.editor', $business));
        $editorPage->assertStatus(200);
        $editorPage->assertSee('Site Theme');
        $editorPage->assertSee('Sky Blue');
        $editorPage->assertSee('Forest Emerald');
        $editorPage->assertSee('Royal Indigo');
        $editorPage->assertSee('Warm Amber');
        $editorPage->assertSee('Modern Rose');
        $editorPage->assertSee('--site-accent: #059669;', false);

        // Public /site/{slug} also receives the exact chosen theme.
        $publicPage = $this->get(route('site.public', $business->slug));
        $publicPage->assertStatus(200);
        $publicPage->assertSee('data-theme="emerald"', false);
        $publicPage->assertSee('--site-accent: #059669;', false);
    }

    public function test_colorful_saas_ui_elements_render_across_all_screens(): void
    {
        $user = User::factory()->create();

        $published = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Published Biz',
            'status' => Business::STATUS_PUBLISHED,
            'is_published' => true,
        ]);

        $needsClarification = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Clarify Biz',
            'status' => Business::STATUS_NEEDS_CLARIFICATION,
            'is_published' => false,
        ]);

        $ready = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Ready Biz',
            'status' => Business::STATUS_READY,
            'is_published' => false,
        ]);

        // Auth showcase colors
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('auth-feature-emerald')
            ->assertSee('auth-feature-indigo')
            ->assertSee('auth-feature-sky');

        $this->actingAs($user);

        // Dashboard stat icon boxes & status-matched card top bars
        $this->get(route('businesses.index'))
            ->assertStatus(200)
            ->assertSee('stat-icon-sky')
            ->assertSee('stat-icon-emerald')
            ->assertSee('stat-icon-amber')
            ->assertSee('business-card-published')
            ->assertSee('business-card-warning')
            ->assertSee('business-card-sky');

        // Create form section icon badges & per-type file pill classes
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('section-icon-sky')
            ->assertSee('section-icon-indigo')
            ->assertSee('section-icon-emerald')
            ->assertSee('file-pill-pdf')
            ->assertSee('file-pill-price')
            ->assertSee('file-pill-photo');

        // Review & Verify AI Indigo buttons
        $this->get(route('businesses.review', $published))
            ->assertStatus(200)
            ->assertSee('btn-ai');

        $this->get(route('businesses.verify', $ready))
            ->assertStatus(200)
            ->assertSee('btn-ai');
    }
}
