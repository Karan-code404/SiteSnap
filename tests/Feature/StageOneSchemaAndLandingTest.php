<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\User;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageOneSchemaAndLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_sitesnap_confirmation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSee('SiteSnap');
        $response->assertSee('css/app.css');
    }

    public function test_business_relationships_casts_and_cascade_deletes_work(): void
    {
        $business = Business::create([
            'name' => 'Karan Bakery',
            'city' => 'Pune',
            'slug' => 'karan-bakery',
            'status' => Business::STATUS_DRAFT,
            'raw_inputs' => [
                'social_links' => ['https://instagram.com/karanbakery'],
                'google_link' => 'https://maps.google.com/?q=karan+bakery',
                'notes' => 'Open daily 8am to 9pm.',
            ],
            'verified_data' => [
                'phone' => '+91-9876543210',
            ],
            'conflicts' => null,
            'is_published' => false,
        ]);

        $asset = BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PRICE_LIST,
            'file_path' => 'uploads/menu.pdf',
            'original_name' => 'menu.pdf',
            'extracted_text' => 'Sourdough Loaf - Rs 180',
        ]);

        $secondSection = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_SERVICES,
            'title' => 'Menu & Pricing',
            'content' => ['items' => [['name' => 'Sourdough Loaf', 'price' => 'Rs 180']]],
            'sort_order' => 2,
        ]);

        $firstSection = WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Welcome',
            'content' => ['headline' => 'Karan Bakery in Pune'],
            'sort_order' => 1,
        ]);

        $freshBusiness = $business->fresh(['assets', 'sections']);

        $this->assertNotNull($freshBusiness);
        $this->assertFalse($freshBusiness->is_published);
        $this->assertSame('Pune', $freshBusiness->city);
        $this->assertSame(['phone' => '+91-9876543210'], $freshBusiness->verified_data);
        $this->assertCount(1, $freshBusiness->assets);
        $this->assertSame($asset->id, $freshBusiness->assets->first()->id);
        $this->assertSame([$firstSection->id, $secondSection->id], $freshBusiness->sections->pluck('id')->all());
        $this->assertSame($business->id, $asset->business->id);
        $this->assertSame($business->id, $firstSection->business->id);

        $business->delete();

        $this->assertDatabaseMissing('business_assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('website_sections', ['id' => $firstSection->id]);
        $this->assertDatabaseMissing('website_sections', ['id' => $secondSection->id]);
    }
}
