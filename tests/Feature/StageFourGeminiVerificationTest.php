<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StageFourGeminiVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_gemini_api_key_flashes_clean_error_without_crashing(): void
    {
        Config::set('services.gemini.api_key', '');

        $business = Business::factory()->create([
            'status' => Business::STATUS_DRAFT,
        ]);

        $response = $this->actingAs($business->user)->post(route('businesses.analyze', $business));

        $response->assertRedirect(route('businesses.review', $business));
        $response->assertSessionHas('error', 'GEMINI_API_KEY is not configured. Add a valid Gemini API key in your .env file before continuing.');

        $business->refresh();
        $this->assertSame(Business::STATUS_DRAFT, $business->status);
    }

    public function test_gemini_rate_limit_flashes_clean_error_without_crashing(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');

        $business = Business::factory()->create([
            'status' => Business::STATUS_DRAFT,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Resource has been exhausted'],
            ], 429),
        ]);

        $response = $this->actingAs($business->user)->post(route('businesses.analyze', $business));

        $response->assertRedirect(route('businesses.review', $business));
        $response->assertSessionHas('error', 'Gemini API rate limit reached. Please wait a moment and try again.');
    }

    public function test_two_step_gemini_pipeline_and_verify_resolution_workflow(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');

        $business = Business::factory()->create([
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'slug' => 'sharma-sweets-ambala',
            'status' => Business::STATUS_DRAFT,
            'raw_inputs' => [
                'google_business_url' => 'https://example.com/sharma',
                'social_links' => ['https://instagram.com/sharmasweets'],
                'notes' => 'Phone: +91-9876543210. Open 8 AM - 9 PM.',
                'scrape_results' => [
                    [
                        'url' => 'https://example.com/sharma',
                        'status' => 'success',
                        'extracted_text' => 'Sharma Sweets Ambala Cantt',
                        'manual_text' => null,
                    ],
                    [
                        'url' => 'https://instagram.com/sharmasweets',
                        'status' => 'blocked',
                        'extracted_text' => null,
                        'manual_text' => 'Instagram Bio: Fresh Kaju Katli daily.',
                    ],
                ],
            ],
        ]);

        BusinessAsset::create([
            'business_id' => $business->id,
            'type' => BusinessAsset::TYPE_PDF,
            'file_path' => 'businesses/1/pdf/menu.pdf',
            'original_name' => 'menu.pdf',
            'extracted_text' => 'Contact: +91-9111122222. Kaju Katli Rs 850/kg.',
        ]);

        $stepBJson = <<<'JSON'
```json
{
  "possible_matches": [
    {
      "name": "Sharma Sweets - Ambala Cantt",
      "address": "12 Nicholson Road, Ambala Cantt",
      "summary": "Traditional mithai shop established 1978."
    },
    {
      "name": "Sharma Sweets & Bakers - Ambala City",
      "address": "44 Model Town, Ambala City",
      "summary": "Bakery and sweets counter."
    }
  ],
  "verified_facts": {
    "business_name": "Sharma Sweets",
    "city": "Ambala",
    "tagline": "Traditional mithai in Ambala",
    "description": "Fresh traditional Indian sweets.",
    "phone": null,
    "email": null,
    "address": null,
    "hours": "8 AM - 9 PM",
    "services": [
      {"name": "Kaju Katli", "price": "Rs 850/kg", "description": null}
    ],
    "social_links": ["https://instagram.com/sharmasweets"]
  },
  "conflicts": [
    {
      "field": "phone",
      "label": "Phone Number",
      "options": [
        {"value": "+91-9876543210", "source": "From Notes"},
        {"value": "+91-9111122222", "source": "From PDF"}
      ]
    }
  ],
  "missing_questions": [
    {
      "field": "email",
      "question": "What is your public contact email address?",
      "placeholder": "contact@example.com"
    },
    {
      "field": "address",
      "question": "What is your full street address?",
      "placeholder": "Shop number, street, city"
    }
  ]
}
```
JSON;

        $callIndex = 0;
        $capturedBodies = [];

        Http::fake(function (HttpRequest $request) use (&$callIndex, &$capturedBodies, $stepBJson) {
            $callIndex++;
            $capturedBodies[] = $request->body();

            if ($callIndex === 1) {
                return Http::response([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [
                                    ['text' => 'Two listings found in Ambala: Sharma Sweets - Ambala Cantt and Sharma Sweets & Bakers - Ambala City.'],
                                ],
                            ],
                            'groundingMetadata' => [
                                'groundingChunks' => [
                                    ['web' => ['uri' => 'https://maps.example.com/1', 'title' => 'Ambala Directory']],
                                ],
                            ],
                        ],
                    ],
                ], 200);
            }

            return Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $stepBJson],
                            ],
                        ],
                    ],
                ],
            ], 200);
        });

        $analyzeResponse = $this->actingAs($business->user)->post(route('businesses.analyze', $business));
        $analyzeResponse->assertRedirect(route('businesses.verify', $business));

        $this->assertSame(2, $callIndex);
        $this->assertStringContainsString('"google_search":{}', $capturedBodies[0]);
        $this->assertStringContainsString('GOLDEN RULE', $capturedBodies[1]);
        $this->assertStringContainsString('Instagram Bio: Fresh Kaju Katli daily.', $capturedBodies[1]);
        $this->assertStringContainsString('Contact: +91-9111122222', $capturedBodies[1]);

        $business->refresh();
        $this->assertSame(Business::STATUS_NEEDS_CLARIFICATION, $business->status);
        $this->assertSame('8 AM - 9 PM', $business->verified_data['hours']);
        $this->assertNull($business->verified_data['phone']);
        $this->assertCount(2, $business->conflicts['possible_matches']);
        $this->assertCount(1, $business->conflicts['conflicts']);
        $this->assertCount(2, $business->conflicts['missing_questions']);

        $verifyPage = $this->get(route('businesses.verify', $business));
        $verifyPage->assertStatus(200);
        $verifyPage->assertSee('Multiple Businesses Found');
        $verifyPage->assertSee('Sharma Sweets - Ambala Cantt');
        $verifyPage->assertSee('Resolve Conflicts');
        $verifyPage->assertSee('From PDF');
        $verifyPage->assertSee('Missing Information');
        $verifyPage->assertSee('Confirmed Facts Preview');

        // Submit verification: select match 0, choose custom phone, answer address, leave email blank.
        $submitResponse = $this->post(route('businesses.verify.store', $business), [
            'selected_match' => '0',
            'conflict_choices' => [
                'phone' => '__custom__',
            ],
            'conflict_custom' => [
                'phone' => '+91-9876500000',
            ],
            'missing_answers' => [
                'email' => '',
                'address' => '12 Nicholson Road, Ambala Cantt',
            ],
        ]);

        $submitResponse->assertRedirect(route('businesses.verify', $business));

        $business->refresh();
        $this->assertSame(Business::STATUS_READY, $business->status);
        $this->assertNull($business->conflicts);
        $this->assertSame('Sharma Sweets - Ambala Cantt', $business->verified_data['business_name']);
        $this->assertSame('+91-9876500000', $business->verified_data['phone']);
        $this->assertSame('12 Nicholson Road, Ambala Cantt', $business->verified_data['address']);
        $this->assertNull($business->verified_data['email']);

        $readyPage = $this->get(route('businesses.verify', $business));
        $readyPage->assertStatus(200);
        $readyPage->assertSee('Ready to Build');
        $readyPage->assertSee('Build Website with AI');
        $readyPage->assertSee('+91-9876500000');
    }

    public function test_analyze_sets_status_ready_directly_when_no_conflicts_or_questions(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');

        $business = Business::factory()->create([
            'name' => 'Clear Cafe',
            'city' => 'Pune',
        ]);

        Http::fakeSequence()
            ->push([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Single cafe found in Pune.']]],
                ]],
            ], 200)
            ->push([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'possible_matches' => [],
                            'verified_facts' => [
                                'business_name' => 'Clear Cafe',
                                'city' => 'Pune',
                                'tagline' => 'Specialty coffee',
                                'description' => 'Roastery in Pune.',
                                'phone' => '+91-9000000000',
                                'email' => 'hello@clearcafe.in',
                                'address' => 'FC Road, Pune',
                                'hours' => '8 AM - 10 PM',
                                'services' => [],
                                'social_links' => [],
                            ],
                            'conflicts' => [],
                            'missing_questions' => [],
                        ]),
                    ]]],
                ]],
            ], 200);

        $response = $this->actingAs($business->user)->post(route('businesses.analyze', $business));

        $response->assertRedirect(route('businesses.verify', $business));

        $business->refresh();
        $this->assertSame(Business::STATUS_READY, $business->status);
    }

    public function test_transient_503_high_demand_automatically_falls_back_to_next_gemini_model(): void
    {
        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-3.5-flash-lite');

        $business = Business::factory()->create([
            'name' => 'Billionairs',
            'city' => 'Ambala Cantt',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'error' => ['message' => 'This model is currently experiencing high demand.'],
            ], 503),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Single business found.']]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [[
                            'text' => json_encode([
                                'possible_matches' => [],
                                'verified_facts' => [
                                    'business_name' => 'Billionairs',
                                    'city' => 'Ambala Cantt',
                                    'tagline' => null,
                                    'description' => null,
                                    'phone' => null,
                                    'email' => null,
                                    'address' => null,
                                    'hours' => null,
                                    'services' => [],
                                    'social_links' => [],
                                ],
                                'conflicts' => [],
                                'missing_questions' => [],
                            ]),
                        ]]],
                    ]],
                ], 200),
        ]);

        $response = $this->actingAs($business->user)->post(route('businesses.analyze', $business));
        $response->assertRedirect(route('businesses.verify', $business));

        $business->refresh();
        $this->assertSame(Business::STATUS_READY, $business->status);
    }
}
