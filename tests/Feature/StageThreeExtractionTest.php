<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\User;
use App\Services\FileExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageThreeExtractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_navigation_and_all_websites_page_render(): void
    {
        $user = User::factory()->create();

        $business = Business::factory()->create([
            'user_id' => $user->id,
            'name' => 'Ambala Roasters',
            'city' => 'Ambala',
            'slug' => 'ambala-roasters-ambala',
        ]);

        $homeResponse = $this->actingAs($user)->get('/');
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('+ New Website');
        $homeResponse->assertSee('All Websites');

        $indexResponse = $this->get(route('businesses.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Ambala Roasters');
        $indexResponse->assertSee(route('businesses.review', $business), false);
    }

    public function test_extract_route_parses_pdfs_price_lists_and_handles_blocked_links_with_manual_fallback(): void
    {
        Storage::fake('public');

        $business = Business::factory()->create([
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'raw_inputs' => [
                'google_business_url' => 'https://example.com/sharma-sweets',
                'social_links' => [
                    'https://www.instagram.com/sharmasweets',
                    'https://www.facebook.com/sharmasweets',
                ],
                'notes' => 'Famous for jalebi.',
            ],
        ]);

        $this->actingAs($business->user);

        $pdfPath = "businesses/{$business->id}/pdf/brochure.pdf";
        Storage::disk('public')->put($pdfPath, $this->buildMinimalPdf('Sharma Sweets Ambala'));

        $scannedPdfPath = "businesses/{$business->id}/pdf/scanned.pdf";
        Storage::disk('public')->put($scannedPdfPath, 'not-a-valid-pdf-binary');

        $csvPath = "businesses/{$business->id}/price_list/prices.csv";
        Storage::disk('public')->put($csvPath, "Item,Price\nKaju Katli,850\nBesan Ladoo,420\n");

        $pdfAsset = BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PDF,
            'file_path' => $pdfPath,
            'original_name' => 'brochure.pdf',
        ]);

        $scannedAsset = BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PDF,
            'file_path' => $scannedPdfPath,
            'original_name' => 'scanned.pdf',
        ]);

        $csvAsset = BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PRICE_LIST,
            'file_path' => $csvPath,
            'original_name' => 'prices.csv',
        ]);

        Http::fake([
            'https://example.com/sharma-sweets' => Http::response(
                '<html><head><title>Sharma Sweets Ambala</title><meta name="description" content="Traditional Indian sweets since 1978."></head><body><h1>Sharma Sweets</h1><p>Fresh mithai and snacks open 8 AM to 10 PM daily.</p></body></html>',
                200
            ),
            'https://www.instagram.com/sharmasweets' => Http::response(
                '<html><head><title>Login • Instagram</title></head><body>Log in to Instagram to see photos and videos.</body></html>',
                200
            ),
            'https://www.facebook.com/sharmasweets' => Http::response('Forbidden', 403),
        ]);

        $extractResponse = $this->post(route('businesses.extract', $business));
        $extractResponse->assertRedirect(route('businesses.review', $business));

        $pdfAsset->refresh();
        $scannedAsset->refresh();
        $csvAsset->refresh();
        $business->refresh();

        $this->assertStringContainsString('Sharma Sweets Ambala', (string) $pdfAsset->extracted_text);
        $this->assertStringContainsString('Could not extract text from PDF', (string) $scannedAsset->extracted_text);
        $this->assertStringContainsString('Kaju Katli,850', (string) $csvAsset->extracted_text);

        $scrapeResults = $business->raw_inputs['scrape_results'] ?? [];
        $this->assertCount(3, $scrapeResults);

        $byUrl = collect($scrapeResults)->keyBy('url');

        $this->assertSame('success', $byUrl['https://example.com/sharma-sweets']['status']);
        $this->assertStringContainsString('Traditional Indian sweets since 1978.', (string) $byUrl['https://example.com/sharma-sweets']['extracted_text']);

        $this->assertSame('blocked', $byUrl['https://www.instagram.com/sharmasweets']['status']);
        $this->assertSame('blocked', $byUrl['https://www.facebook.com/sharmasweets']['status']);

        $reviewResponse = $this->get(route('businesses.review', $business));
        $reviewResponse->assertStatus(200);
        $reviewResponse->assertSee('Business Inputs');
        $reviewResponse->assertSee('Data &amp; Sources', false);
        $reviewResponse->assertSee('Verify &amp; Resolve', false);
        $reviewResponse->assertSee('Website Editor');
        $reviewResponse->assertSee('step-indicator');
        $reviewResponse->assertSee('Read Successfully');
        $reviewResponse->assertSee('Blocked by Site');
        $reviewResponse->assertSee("We couldn't read this link automatically. Paste your bio, services, or contact details here:", false);
        $reviewResponse->assertSee('Next: Analyze with AI &amp; Check Conflicts', false);

        $fallbackResponse = $this->post(route('businesses.manual-fallback', $business), [
            'url' => 'https://www.instagram.com/sharmasweets',
            'manual_text' => 'Instagram Bio: Pure desi ghee sweets in Ambala Cantt. Call +91-9876543210.',
        ]);

        $fallbackResponse->assertRedirect(route('businesses.review', $business));

        $business->refresh();
        $updatedByUrl = collect($business->raw_inputs['scrape_results'])->keyBy('url');
        $this->assertSame(
            'Instagram Bio: Pure desi ghee sweets in Ambala Cantt. Call +91-9876543210.',
            $updatedByUrl['https://www.instagram.com/sharmasweets']['manual_text']
        );

        // Re-running extraction preserves previously saved manual fallback text.
        $this->post(route('businesses.extract', $business))->assertRedirect(route('businesses.review', $business));
        $business->refresh();
        $afterRerunByUrl = collect($business->raw_inputs['scrape_results'])->keyBy('url');
        $this->assertSame(
            'Instagram Bio: Pure desi ghee sweets in Ambala Cantt. Call +91-9876543210.',
            $afterRerunByUrl['https://www.instagram.com/sharmasweets']['manual_text']
        );
    }

    public function test_empty_pdf_gets_no_selectable_text_flag(): void
    {
        Storage::fake('public');

        $business = Business::factory()->create();
        $emptyPdfPath = "businesses/{$business->id}/pdf/blank.pdf";
        Storage::disk('public')->put($emptyPdfPath, $this->buildMinimalPdf(''));

        $asset = BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PDF,
            'file_path' => $emptyPdfPath,
            'original_name' => 'blank.pdf',
        ]);

        app(FileExtractionService::class)->extractForBusiness($business);

        $asset->refresh();
        $this->assertSame(FileExtractionService::NO_TEXT_PDF_FLAG, $asset->extracted_text);
    }

    /**
     * Build a minimal valid PDF 1.4 binary string containing the supplied text.
     */
    private function buildMinimalPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = $escaped !== ''
            ? "BT /F1 12 Tf 72 720 Td ({$escaped}) Tj ET"
            : '';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($objects as $number => $unused) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
