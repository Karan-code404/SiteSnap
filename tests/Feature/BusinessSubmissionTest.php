<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_creation_form_and_recent_businesses(): void
    {
        $user = User::factory()->create();

        $existing = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'status' => Business::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertStatus(200);
        $response->assertSee('Basic Details');
        $response->assertSee('Online Links');
        $response->assertSee('Files &amp; Photos', false);
        $response->assertSee('name="pdfs[]"', false);
        $response->assertSee('name="price_lists[]"', false);
        $response->assertSee('name="photos[]"', false);
        $response->assertSee('file-pill-remove');
        $response->assertSee('Recent Websites');
        $response->assertSee('Sharma Sweets');
        $response->assertSee('Ambala');
        $response->assertSee(route('businesses.review', $existing), false);
    }

    public function test_submission_validates_required_fields_urls_and_file_mimes(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/businesses', [
            'name' => '',
            'city' => '',
            'google_business_url' => 'not-a-valid-url',
            'social_links' => "https://instagram.com/valid\ninvalid-line",
            'pdfs' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            'photos' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')],
        ]);

        $response->assertSessionHasErrors([
            'name',
            'city',
            'google_business_url',
            'social_links',
            'pdfs.0',
            'photos.0',
        ]);

        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_business_submission_persists_record_assets_and_unique_slug(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user);

        Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
        ]);

        $pdf = UploadedFile::fake()->create('brochure.pdf', 256, 'application/pdf');
        $priceList = UploadedFile::fake()->create('menu.csv', 64, 'text/csv');
        $photo = UploadedFile::fake()->create('shopfront.jpg', 300, 'image/jpeg');

        $response = $this->post('/businesses', [
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'google_business_url' => 'https://maps.google.com/?q=sharma+sweets+ambala',
            'social_links' => "https://instagram.com/sharmasweets\r\n\r\n  https://facebook.com/sharmasweets  ",
            'notes' => 'Open 8am to 10pm daily.',
            'pdfs' => [$pdf],
            'price_lists' => [$priceList],
            'photos' => [$photo],
        ]);

        $business = Business::query()->where('slug', 'sharma-sweets-ambala-2')->first();

        $this->assertNotNull($business);
        $this->assertSame(Business::STATUS_DRAFT, $business->status);
        $this->assertSame([
            'google_business_url' => 'https://maps.google.com/?q=sharma+sweets+ambala',
            'social_links' => [
                'https://instagram.com/sharmasweets',
                'https://facebook.com/sharmasweets',
            ],
            'notes' => 'Open 8am to 10pm daily.',
            'design_preference' => null,
        ], $business->raw_inputs);

        $response->assertRedirect(route('businesses.review', $business));

        $this->assertCount(3, $business->assets);

        $pdfAsset = $business->assets->firstWhere('type', BusinessAsset::TYPE_PDF);
        $priceListAsset = $business->assets->firstWhere('type', BusinessAsset::TYPE_PRICE_LIST);
        $photoAsset = $business->assets->firstWhere('type', BusinessAsset::TYPE_PHOTO);

        $this->assertNotNull($pdfAsset);
        $this->assertSame('brochure.pdf', $pdfAsset->original_name);
        $this->assertStringStartsWith("businesses/{$business->id}/pdf/", $pdfAsset->file_path);
        Storage::disk('public')->assertExists($pdfAsset->file_path);

        $this->assertNotNull($priceListAsset);
        $this->assertSame('menu.csv', $priceListAsset->original_name);
        $this->assertStringStartsWith("businesses/{$business->id}/price_list/", $priceListAsset->file_path);
        Storage::disk('public')->assertExists($priceListAsset->file_path);

        $this->assertNotNull($photoAsset);
        $this->assertSame('shopfront.jpg', $photoAsset->original_name);
        $this->assertStringStartsWith("businesses/{$business->id}/photo/", $photoAsset->file_path);
        Storage::disk('public')->assertExists($photoAsset->file_path);

        $reviewResponse = $this->get(route('businesses.review', $business));

        $reviewResponse->assertStatus(200);
        $reviewResponse->assertSee('Sharma Sweets');
        $reviewResponse->assertSee('sharma-sweets-ambala-2');
        $reviewResponse->assertSee('brochure.pdf');
        $reviewResponse->assertSee('menu.csv');
        $reviewResponse->assertSee('shopfront.jpg');
        $reviewResponse->assertSee('storage/'.$photoAsset->file_path, false);
        $reviewResponse->assertSee('Next: Analyze with AI &amp; Check Conflicts', false);
    }
}
