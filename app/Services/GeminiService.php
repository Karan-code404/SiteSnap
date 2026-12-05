<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\WebsiteSection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiService
{
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private const REQUEST_TIMEOUT_SECONDS = 45;

    private const DEFAULT_MODEL = 'gemini-3.5-flash-lite';

    /** @var list<string> */
    private const FALLBACK_MODELS = [
        'gemini-3.5-flash-lite',
        'gemini-3.1-flash-lite',
        'gemini-3-flash-preview',
    ];

    /**
     * Run the 2-step Gemini pipeline (Step A web search grounding + Step B strict fact reconciliation).
     *
     * @return array{
     *     web_search_summary: string,
     *     possible_matches: list<array{name: string, address: ?string, summary: ?string}>,
     *     verified_facts: array{
     *         business_name: string,
     *         city: string,
     *         tagline: ?string,
     *         description: ?string,
     *         phone: ?string,
     *         email: ?string,
     *         address: ?string,
     *         hours: ?string,
     *         services: list<array{name: string, price: ?string, description: ?string}>,
     *         social_links: list<string>
     *     },
     *     conflicts: list<array{field: string, label: string, options: list<array{value: string, source: string}>}>,
     *     missing_questions: list<array{field: string, question: string, placeholder: ?string}>
     * }
     */
    public function analyzeBusiness(Business $business): array
    {
        ['api_key' => $apiKey, 'model' => $model] = $this->resolveApiConfig();

        $business->loadMissing('assets');

        $webSearchSummary = $this->runWebSearchGrounding($business, $apiKey, $model);
        $reconciled = $this->runFactReconciliation($business, $webSearchSummary, $apiKey, $model);

        return [
            'web_search_summary' => $webSearchSummary,
            'possible_matches' => $reconciled['possible_matches'],
            'verified_facts' => $reconciled['verified_facts'],
            'conflicts' => $reconciled['conflicts'],
            'missing_questions' => $reconciled['missing_questions'],
        ];
    }

    /**
     * Generate 5 structured website sections strictly from verified_data and persist them in website_sections.
     *
     * @return Collection<int, WebsiteSection>
     */
    public function generateWebsiteSections(Business $business): Collection
    {
        ['api_key' => $apiKey, 'model' => $model] = $this->resolveApiConfig();

        $verified = $this->verifiedFactsWithDefaults($business);
        $designPreference = $this->nullableString($business->raw_inputs['design_preference'] ?? null);

        $photos = $business->assets()
            ->where('type', BusinessAsset::TYPE_PHOTO)
            ->get(['id', 'file_path', 'original_name'])
            ->map(static fn (BusinessAsset $asset): array => [
                'id' => $asset->id,
                'original_name' => $asset->original_name,
                'file_path' => $asset->file_path,
            ])
            ->values()
            ->all();

        $systemPrompt = <<<'PROMPT'
You are an editorial website copywriter for SiteSnap.
GOLDEN RULE: Generate website copy strictly from the verified facts provided. NEVER invent phone numbers, addresses, prices, opening hours, reviews, testimonials, or services that are not in the input. If a detail is null or missing, leave that field empty/null in JSON. Design preference ONLY affects copy tone, color theme, and layout style — NEVER invent business facts.

Return ONLY valid JSON (no markdown, no explanation) with these exact 6 top-level keys:
{
  "design": {
    "theme_color": "sky|emerald|indigo|amber|rose",
    "layout_style": "modern|minimal|editorial"
  },
  "hero": {
    "headline": "Clear, authentic headline grounded in the business name, city, or verified tagline",
    "subheadline": "Concise 1-2 sentence value proposition from verified facts or null",
    "cta_text": "Short action label e.g. Contact Us or View Offerings"
  },
  "about": {
    "heading": "About Us",
    "story": "Editorial paragraph written strictly from verified description/facts or null",
    "highlights": ["Only factual highlights present in verified input"]
  },
  "services": {
    "heading": "Services & Offerings",
    "items": [
      {"name": "Exact verified service/item name", "price": "Exact verified price or null", "description": "Short verified description or null"}
    ]
  },
  "gallery": {
    "heading": "Photo Gallery",
    "caption": "Brief factual caption referencing the business photos or null"
  },
  "contact": {
    "heading": "Visit & Contact",
    "phone": "Exact verified phone or null",
    "email": "Exact verified email or null",
    "address": "Exact verified address or null",
    "hours": "Exact verified opening hours or null",
    "social_links": ["Exact verified social URLs"]
  }
}

Rules:
- Choose "design.theme_color" from ["sky", "emerald", "indigo", "amber", "rose"] and "design.layout_style" from ["modern", "minimal", "editorial"] to best match design_preference (default to "sky" and "modern" if none provided).
- Tailor the copy tone of headlines, story, and captions to match design_preference without inventing any facts.
- If verified_facts.services is empty, return "items": [] for services.
- Never fabricate prices, ratings, awards, founding years, or contact details not present in the input.
- Keep copy natural, concise, and free of hype or filler.
PROMPT;

        $inputJson = json_encode([
            'verified_facts' => $verified,
            'uploaded_photos' => $photos,
            'design_preference' => $designPreference,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => "Verified business input:\n{$inputJson}"],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.2,
            ],
        ];

        $responseData = $this->callGemini($model, $apiKey, $payload);
        $rawJson = $this->extractResponseText($responseData);
        $decoded = $this->decodeStrictJson($rawJson);
        $sectionsPayload = $this->normalizeSectionsPayload($decoded, $verified, $business);
        $designChoice = $this->normalizeDesignChoice($decoded['design'] ?? []);

        return DB::transaction(function () use ($business, $sectionsPayload, $designChoice): Collection {
            $verifiedData = is_array($business->verified_data) ? $business->verified_data : [];
            $verifiedData['layout_style'] = $designChoice['layout_style'];
            if (! ($verifiedData['theme_manual_override'] ?? false)) {
                $verifiedData['theme_color'] = $designChoice['theme_color'];
            }
            $business->update(['verified_data' => $verifiedData]);

            $business->sections()->delete();

            foreach ($sectionsPayload as $sectionData) {
                $business->sections()->create($sectionData);
            }

            return $business->sections()->get();
        });
    }

    /**
     * Regenerate a single WebsiteSection using verified_data, current content, and an optional user instruction.
     */
    public function regenerateSection(
        Business $business,
        WebsiteSection $section,
        ?string $instruction = null,
    ): WebsiteSection {
        ['api_key' => $apiKey, 'model' => $model] = $this->resolveApiConfig();

        $verified = $this->verifiedFactsWithDefaults($business);
        $designPreference = $this->nullableString($business->raw_inputs['design_preference'] ?? null);
        $sectionKey = $section->section_key;
        $schemaExample = $this->sectionSchemaDescription($sectionKey);

        $systemPrompt = <<<PROMPT
You are an editorial website copywriter for SiteSnap regenerating ONLY the "{$sectionKey}" section.
GOLDEN RULE: NEVER invent new facts, prices, phone numbers, addresses, opening hours, reviews, or services that are not in verified_facts. If a detail is null or missing in verified_facts, leave that field null/empty in JSON.

Return ONLY valid JSON (no markdown, no explanation) matching this exact schema for "{$sectionKey}":
{$schemaExample}
PROMPT;

        $userPayload = [
            'verified_facts' => $verified,
            'section_key' => $sectionKey,
            'current_content' => $section->content ?? [],
            'design_preference' => $designPreference,
            'layout_style' => $verified['layout_style'] ?? 'modern',
            'instruction' => $this->nullableString($instruction),
        ];

        $inputJson = json_encode($userPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => "Regenerate this section strictly from verified facts:\n{$inputJson}"],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.25,
            ],
        ];

        $responseData = $this->callGemini($model, $apiKey, $payload);
        $rawJson = $this->extractResponseText($responseData);
        $decoded = $this->decodeStrictJson($rawJson);

        if (isset($decoded[$sectionKey]) && is_array($decoded[$sectionKey])) {
            $decoded = $decoded[$sectionKey];
        }

        $normalized = $this->normalizeSingleSection($sectionKey, $decoded, $verified, $business);

        $section->update([
            'title' => $normalized['title'],
            'content' => $normalized['content'],
        ]);

        return $section->fresh() ?? $section;
    }

    /**
     * Return verified_data merged with safe business_name and city defaults.
     *
     * @return array<string, mixed>
     */
    private function verifiedFactsWithDefaults(Business $business): array
    {
        $verified = is_array($business->verified_data) ? $business->verified_data : [];
        if (empty($verified['business_name'])) {
            $verified['business_name'] = $business->name;
        }
        if (empty($verified['city'])) {
            $verified['city'] = $business->city;
        }

        return $verified;
    }

    /**
     * Return the JSON schema description for a single section key.
     */
    private function sectionSchemaDescription(string $sectionKey): string
    {
        return match ($sectionKey) {
            WebsiteSection::SECTION_HERO => '{"headline": "string", "subheadline": "string or null", "cta_text": "string or null"}',
            WebsiteSection::SECTION_ABOUT => '{"heading": "string", "story": "string or null", "highlights": ["string"]}',
            WebsiteSection::SECTION_SERVICES => '{"heading": "string", "items": [{"name": "string", "price": "string or null", "description": "string or null"}]}',
            WebsiteSection::SECTION_GALLERY => '{"heading": "string", "caption": "string or null"}',
            WebsiteSection::SECTION_CONTACT => '{"heading": "string", "phone": "string or null", "email": "string or null", "address": "string or null", "hours": "string or null", "social_links": ["string"]}',
            default => '{}',
        };
    }

    /**
     * Resolve and validate Gemini API configuration.
     *
     * @return array{api_key: string, model: string}
     */
    private function resolveApiConfig(): array
    {
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new GeminiException('GEMINI_API_KEY is not configured. Add a valid Gemini API key in your .env file before continuing.');
        }

        $model = trim((string) config('services.gemini.model', self::DEFAULT_MODEL));
        if ($model === '') {
            $model = self::DEFAULT_MODEL;
        }

        return [
            'api_key' => $apiKey,
            'model' => $model,
        ];
    }

    /**
     * Step A: Search the web via Gemini Google Search grounding for public facts and possible duplicate businesses.
     */
    private function runWebSearchGrounding(Business $business, string $apiKey, string $model): string
    {
        $rawInputs = $business->raw_inputs ?? [];
        $googleUrl = $rawInputs['google_business_url'] ?? null;

        $prompt = implode("\n", array_filter([
            "Search the web for public information about the business \"{$business->name}\" located in \"{$business->city}\".",
            is_string($googleUrl) && trim($googleUrl) !== '' ? "Submitted Google link for reference: {$googleUrl}" : null,
            'Your task:',
            '1. Explicitly check whether MULTIPLE distinct businesses share this same name in that city (for example, different branches or unrelated owners with the same name). List each distinct match with its name, address, and a short summary if more than one exists.',
            '2. List any publicly confirmed phone numbers, street addresses, opening hours, services/products, prices, and official links you find.',
            '3. For every fact you report, state the exact source name or URL.',
            '4. If nothing reliable is found online, state that clearly instead of guessing.',
        ]));

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'tools' => [
                [
                    'google_search' => (object) [],
                ],
            ],
        ];

        try {
            $responseData = $this->callGemini($model, $apiKey, $payload);
        } catch (GeminiException $exception) {
            if (in_array($exception->httpStatus, [400, 429], true)) {
                return 'Web search grounding unavailable under current API quota; reconciling strictly from submitted notes, documents, and scraped links.';
            }

            throw $exception;
        }

        $text = $this->extractResponseText($responseData);

        if ($text === '') {
            return 'No public web search results were returned.';
        }

        $groundingNotes = $this->extractGroundingCitations($responseData);
        if ($groundingNotes !== '') {
            return "{$text}\n\nGrounding Sources:\n{$groundingNotes}";
        }

        return $text;
    }

    /**
     * Step B: Reconcile all collected sources into strict Golden-Rule JSON.
     *
     * @return array{
     *     possible_matches: list<array{name: string, address: ?string, summary: ?string}>,
     *     verified_facts: array{
     *         business_name: string,
     *         city: string,
     *         tagline: ?string,
     *         description: ?string,
     *         phone: ?string,
     *         email: ?string,
     *         address: ?string,
     *         hours: ?string,
     *         services: list<array{name: string, price: ?string, description: ?string}>,
     *         social_links: list<string>
     *     },
     *     conflicts: list<array{field: string, label: string, options: list<array{value: string, source: string}>}>,
     *     missing_questions: list<array{field: string, question: string, placeholder: ?string}>
     * }
     */
    private function runFactReconciliation(
        Business $business,
        string $webSearchSummary,
        string $apiKey,
        string $model,
    ): array {
        $systemPrompt = <<<'PROMPT'
You are a strict fact-checking and website data extraction assistant for SiteSnap.
GOLDEN RULE: NEVER invent or guess any fact (phone, address, prices, hours, email, services, testimonials). If a fact is not explicitly present in the provided sources, set it to null.

Return ONLY valid JSON (no markdown, no explanation) matching this exact structure:
{
  "possible_matches": [
    {"name": "string", "address": "string or null", "summary": "string or null"}
  ],
  "verified_facts": {
    "business_name": "string",
    "city": "string",
    "tagline": "string or null",
    "description": "string or null",
    "phone": "string or null",
    "email": "string or null",
    "address": "string or null",
    "hours": "string or null",
    "services": [
      {"name": "string", "price": "string or null", "description": "string or null"}
    ],
    "social_links": ["string"]
  },
  "conflicts": [
    {
      "field": "phone|email|address|hours|tagline|description",
      "label": "Human readable label e.g. Phone Number",
      "options": [
        {"value": "exact value from source", "source": "e.g. From PDF, From Notes, From Scraped Link, From Web Search"}
      ]
    }
  ],
  "missing_questions": [
    {
      "field": "phone|email|address|hours",
      "question": "Short question asking the owner for the missing detail",
      "placeholder": "Example format or null"
    }
  ]
}

Rules:
- Populate "possible_matches" ONLY if the sources or web search show multiple distinct businesses with the same name in that city; otherwise return [].
- Put ONLY undisputed facts into "verified_facts". If two sources disagree on a field (such as two different phone numbers or addresses), set that field to null in "verified_facts" and add an entry in "conflicts" with each option and its source.
- Do not fabricate prices or descriptions for services; only include prices/descriptions explicitly stated in the sources.
- Include "missing_questions" for important missing website fields (phone, address, hours, email) that have neither a verified value nor a conflict.
PROMPT;

        $sourcesContext = $this->compileSourcesContext($business, $webSearchSummary);

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $sourcesContext],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.1,
            ],
        ];

        $responseData = $this->callGemini($model, $apiKey, $payload);
        $rawJson = $this->extractResponseText($responseData);
        $decoded = $this->decodeStrictJson($rawJson);

        return $this->normalizeReconciliationPayload($decoded, $business);
    }

    /**
     * Compile all business inputs, extracted documents, scraped pages, manual pastes, and web search results.
     */
    private function compileSourcesContext(Business $business, string $webSearchSummary): string
    {
        $rawInputs = $business->raw_inputs ?? [];
        $sections = [];

        $sections[] = "=== SUBMITTED BUSINESS RECORD ===\n"
            ."Business Name: {$business->name}\n"
            ."City: {$business->city}\n"
            .'Google Business URL: '.($rawInputs['google_business_url'] ?? 'None')."\n"
            .'Social Links: '.(! empty($rawInputs['social_links']) ? implode(', ', $rawInputs['social_links']) : 'None')."\n"
            .'Owner Notes: '.($rawInputs['notes'] ?? 'None');

        $assetLines = [];
        foreach ($business->assets as $asset) {
            if ($asset->extracted_text === null || trim($asset->extracted_text) === '') {
                continue;
            }
            $assetLines[] = "--- Asset ({$asset->type}): {$asset->original_name} ---\n{$asset->extracted_text}";
        }
        $sections[] = "=== EXTRACTED DOCUMENTS & PRICE LISTS ===\n"
            .(! empty($assetLines) ? implode("\n\n", $assetLines) : 'None');

        $linkLines = [];
        foreach ($rawInputs['scrape_results'] ?? [] as $item) {
            if (! is_array($item) || empty($item['url'])) {
                continue;
            }
            $url = $item['url'];
            $status = $item['status'] ?? 'unknown';
            $entry = "URL: {$url} (status: {$status})";
            if (! empty($item['extracted_text'])) {
                $entry .= "\nScraped Text:\n{$item['extracted_text']}";
            }
            if (! empty($item['manual_text'])) {
                $entry .= "\nManual Fallback Provided by Owner:\n{$item['manual_text']}";
            }
            $linkLines[] = $entry;
        }
        $sections[] = "=== SCRAPED LINKS & MANUAL FALLBACKS ===\n"
            .(! empty($linkLines) ? implode("\n\n", $linkLines) : 'None');

        $sections[] = "=== WEB SEARCH GROUNDING (STEP A) ===\n{$webSearchSummary}";

        return implode("\n\n", $sections);
    }

    /**
     * Execute an HTTP POST request against the Gemini generateContent endpoint.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function callGemini(string $model, string $apiKey, array $payload): array
    {
        $candidateModels = array_values(array_unique([$model, ...self::FALLBACK_MODELS]));
        $lastDetail = 'Service temporarily unavailable.';

        foreach ($candidateModels as $index => $candidateModel) {
            if ($index > 0) {
                usleep(250000);
            }

            $endpoint = self::API_BASE_URL.'/'.rawurlencode($candidateModel).':generateContent';

            try {
                $response = Http::timeout(self::REQUEST_TIMEOUT_SECONDS)
                    ->withOptions($this->httpTransportOptions())
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post($endpoint, $payload);
            } catch (ConnectionException $exception) {
                throw new GeminiException('Gemini API request timed out or could not connect. Please try again in a moment.', null, $exception);
            } catch (Throwable $exception) {
                throw new GeminiException('Unexpected error while contacting Gemini API: '.$exception->getMessage(), null, $exception);
            }

            if ($response->status() === 401 || $response->status() === 403) {
                throw new GeminiException('Gemini API rejected the API key. Check GEMINI_API_KEY in your .env file.', $response->status());
            }

            if ($response->status() === 429) {
                throw new GeminiException('Gemini API rate limit reached. Please wait a moment and try again.', 429);
            }

            if (in_array($response->status(), [500, 502, 503, 504], true)) {
                $apiMessage = $response->json('error.message');
                $lastDetail = is_string($apiMessage) && $apiMessage !== '' ? $apiMessage : "HTTP {$response->status()}";

                continue;
            }

            if ($response->failed()) {
                $apiMessage = $response->json('error.message');
                $detail = is_string($apiMessage) && $apiMessage !== '' ? $apiMessage : "HTTP {$response->status()}";

                throw new GeminiException("Gemini API request failed: {$detail}", $response->status());
            }

            $json = $response->json();
            if (! is_array($json)) {
                throw new GeminiException('Gemini API returned an invalid response payload.');
            }

            return $json;
        }

        throw new GeminiException("Gemini is temporarily experiencing high demand across backup models ({$lastDetail}). Please try again in a few seconds.", 503);
    }

    /**
     * Build reliable HTTP client transport options (IPv4 + Windows native CA store).
     *
     * @return array<string, mixed>
     */
    private function httpTransportOptions(): array
    {
        $options = [
            'force_ip_resolve' => 'v4',
        ];

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $options['curl'] = [
                CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA,
            ];
        }

        return $options;
    }

    /**
     * Extract concatenated text parts from the first Gemini candidate.
     *
     * @param  array<string, mixed>  $responseData
     */
    private function extractResponseText(array $responseData): string
    {
        $parts = $responseData['candidates'][0]['content']['parts'] ?? [];
        if (! is_array($parts)) {
            return '';
        }

        $chunks = [];
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * Extract web citation URLs from Gemini grounding metadata when available.
     *
     * @param  array<string, mixed>  $responseData
     */
    private function extractGroundingCitations(array $responseData): string
    {
        $chunks = $responseData['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [];
        if (! is_array($chunks)) {
            return '';
        }

        $lines = [];
        foreach ($chunks as $chunk) {
            $web = is_array($chunk) ? ($chunk['web'] ?? null) : null;
            if (! is_array($web)) {
                continue;
            }
            $uri = $web['uri'] ?? null;
            $title = $web['title'] ?? null;
            if (is_string($uri) && $uri !== '') {
                $label = is_string($title) && $title !== '' ? $title : $uri;
                $lines[] = "- {$label}: {$uri}";
            }
        }

        return implode("\n", array_values(array_unique($lines)));
    }

    /**
     * Strip optional markdown code fences and decode JSON strictly.
     *
     * @return array<string, mixed>
     */
    private function decodeStrictJson(string $rawText): array
    {
        $cleaned = trim($rawText);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $cleaned, $matches) === 1) {
            $cleaned = trim($matches[1]);
        }

        if ($cleaned === '') {
            throw new GeminiException('Gemini returned an empty analysis response. Please try again.');
        }

        $decoded = json_decode($cleaned, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw new GeminiException('Gemini returned malformed JSON during fact verification. Please try again.');
        }

        return $decoded;
    }

    /**
     * Normalize Gemini's JSON output into a predictable schema with safe defaults.
     *
     * @param  array<string, mixed>  $decoded
     * @return array{
     *     possible_matches: list<array{name: string, address: ?string, summary: ?string}>,
     *     verified_facts: array{
     *         business_name: string,
     *         city: string,
     *         tagline: ?string,
     *         description: ?string,
     *         phone: ?string,
     *         email: ?string,
     *         address: ?string,
     *         hours: ?string,
     *         services: list<array{name: string, price: ?string, description: ?string}>,
     *         social_links: list<string>
     *     },
     *     conflicts: list<array{field: string, label: string, options: list<array{value: string, source: string}>}>,
     *     missing_questions: list<array{field: string, question: string, placeholder: ?string}>
     * }
     */
    private function normalizeReconciliationPayload(array $decoded, Business $business): array
    {
        $possibleMatches = [];
        foreach ($decoded['possible_matches'] ?? [] as $match) {
            if (! is_array($match) || empty($match['name'])) {
                continue;
            }
            $possibleMatches[] = [
                'name' => (string) $match['name'],
                'address' => $this->nullableString($match['address'] ?? null),
                'summary' => $this->nullableString($match['summary'] ?? null),
            ];
        }

        $rawFacts = is_array($decoded['verified_facts'] ?? null) ? $decoded['verified_facts'] : [];
        $services = [];
        foreach ($rawFacts['services'] ?? [] as $service) {
            if (! is_array($service) || empty($service['name'])) {
                continue;
            }
            $services[] = [
                'name' => (string) $service['name'],
                'price' => $this->nullableString($service['price'] ?? null),
                'description' => $this->nullableString($service['description'] ?? null),
            ];
        }

        $socialLinks = [];
        foreach ($rawFacts['social_links'] ?? ($business->raw_inputs['social_links'] ?? []) as $link) {
            if (is_string($link) && trim($link) !== '') {
                $socialLinks[] = trim($link);
            }
        }

        $verifiedFacts = [
            'business_name' => $this->nullableString($rawFacts['business_name'] ?? null) ?? $business->name,
            'city' => $this->nullableString($rawFacts['city'] ?? null) ?? $business->city,
            'tagline' => $this->nullableString($rawFacts['tagline'] ?? null),
            'description' => $this->nullableString($rawFacts['description'] ?? null),
            'phone' => $this->nullableString($rawFacts['phone'] ?? null),
            'email' => $this->nullableString($rawFacts['email'] ?? null),
            'address' => $this->nullableString($rawFacts['address'] ?? null),
            'hours' => $this->nullableString($rawFacts['hours'] ?? null),
            'services' => $services,
            'social_links' => array_values(array_unique($socialLinks)),
        ];

        $conflicts = [];
        foreach ($decoded['conflicts'] ?? [] as $conflict) {
            if (! is_array($conflict) || empty($conflict['field'])) {
                continue;
            }
            $options = [];
            foreach ($conflict['options'] ?? [] as $option) {
                if (! is_array($option) || ! isset($option['value']) || trim((string) $option['value']) === '') {
                    continue;
                }
                $options[] = [
                    'value' => trim((string) $option['value']),
                    'source' => $this->nullableString($option['source'] ?? null) ?? 'Source',
                ];
            }
            if (! empty($options)) {
                $conflicts[] = [
                    'field' => (string) $conflict['field'],
                    'label' => $this->nullableString($conflict['label'] ?? null) ?? ucfirst(str_replace('_', ' ', (string) $conflict['field'])),
                    'options' => $options,
                ];
            }
        }

        $missingQuestions = [];
        foreach ($decoded['missing_questions'] ?? [] as $question) {
            if (! is_array($question) || empty($question['field']) || empty($question['question'])) {
                continue;
            }
            $missingQuestions[] = [
                'field' => (string) $question['field'],
                'question' => (string) $question['question'],
                'placeholder' => $this->nullableString($question['placeholder'] ?? null),
            ];
        }

        return [
            'possible_matches' => $possibleMatches,
            'verified_facts' => $verifiedFacts,
            'conflicts' => $conflicts,
            'missing_questions' => $missingQuestions,
        ];
    }

    /**
     * Normalize generated section JSON and enforce strict grounding against verified_data.
     *
     * @param  array<string, mixed>  $decoded
     * @param  array<string, mixed>  $verified
     * @return list<array{section_key: string, title: string, content: array<string, mixed>, sort_order: int}>
     */
    private function normalizeSectionsPayload(array $decoded, array $verified, Business $business): array
    {
        $orderedKeys = [
            WebsiteSection::SECTION_HERO => 1,
            WebsiteSection::SECTION_ABOUT => 2,
            WebsiteSection::SECTION_SERVICES => 3,
            WebsiteSection::SECTION_GALLERY => 4,
            WebsiteSection::SECTION_CONTACT => 5,
        ];

        $sections = [];

        foreach ($orderedKeys as $sectionKey => $sortOrder) {
            $rawSection = is_array($decoded[$sectionKey] ?? null) ? $decoded[$sectionKey] : [];
            $normalized = $this->normalizeSingleSection($sectionKey, $rawSection, $verified, $business);

            $sections[] = [
                'section_key' => $sectionKey,
                'title' => $normalized['title'],
                'content' => $normalized['content'],
                'sort_order' => $sortOrder,
            ];
        }

        return $sections;
    }

    /**
     * Normalize a single section JSON payload and enforce Golden Rule grounding against verified_data.
     *
     * @param  array<string, mixed>  $rawSection
     * @param  array<string, mixed>  $verified
     * @return array{title: string, content: array<string, mixed>}
     */
    private function normalizeSingleSection(
        string $sectionKey,
        array $rawSection,
        array $verified,
        Business $business,
    ): array {
        if ($sectionKey === WebsiteSection::SECTION_HERO) {
            return [
                'title' => 'Hero',
                'content' => [
                    'headline' => $this->nullableString($rawSection['headline'] ?? null)
                        ?? $this->nullableString($verified['business_name'] ?? null)
                        ?? $business->name,
                    'subheadline' => $this->nullableString($rawSection['subheadline'] ?? null)
                        ?? $this->nullableString($verified['tagline'] ?? null),
                    'cta_text' => $this->nullableString($rawSection['cta_text'] ?? null),
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_ABOUT) {
            $highlights = [];
            foreach ($rawSection['highlights'] ?? [] as $highlight) {
                if (is_string($highlight) && trim($highlight) !== '') {
                    $highlights[] = trim($highlight);
                }
            }
            $heading = $this->nullableString($rawSection['heading'] ?? null) ?? "About {$business->name}";

            return [
                'title' => $heading,
                'content' => [
                    'heading' => $heading,
                    'story' => $this->nullableString($rawSection['story'] ?? null)
                        ?? $this->nullableString($verified['description'] ?? null),
                    'highlights' => $highlights,
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_SERVICES) {
            $verifiedServices = is_array($verified['services'] ?? null) ? $verified['services'] : [];
            $heading = $this->nullableString($rawSection['heading'] ?? null) ?? 'Services & Offerings';

            return [
                'title' => $heading,
                'content' => [
                    'heading' => $heading,
                    'items' => $this->reconcileGeneratedServices($rawSection['items'] ?? [], $verifiedServices),
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_GALLERY) {
            $heading = $this->nullableString($rawSection['heading'] ?? null) ?? 'Gallery';

            return [
                'title' => $heading,
                'content' => [
                    'heading' => $heading,
                    'caption' => $this->nullableString($rawSection['caption'] ?? null),
                ],
            ];
        }

        $verifiedSocials = [];
        foreach ($verified['social_links'] ?? [] as $link) {
            if (is_string($link) && trim($link) !== '') {
                $verifiedSocials[] = trim($link);
            }
        }
        $contactHeading = $this->nullableString($rawSection['heading'] ?? null) ?? 'Contact & Hours';

        return [
            'title' => $contactHeading,
            'content' => [
                'heading' => $contactHeading,
                'phone' => $this->nullableString($verified['phone'] ?? null),
                'email' => $this->nullableString($verified['email'] ?? null),
                'address' => $this->nullableString($verified['address'] ?? null),
                'hours' => $this->nullableString($verified['hours'] ?? null),
                'social_links' => array_values(array_unique($verifiedSocials)),
            ],
        ];
    }

    /**
     * Ensure generated services never invent items or prices absent from verified_data.
     *
     * @param  array<int, mixed>  $verifiedServices
     * @return list<array{name: string, price: ?string, description: ?string}>
     */
    private function reconcileGeneratedServices(mixed $generatedItems, array $verifiedServices): array
    {
        if (empty($verifiedServices)) {
            return [];
        }

        $verifiedByName = [];
        foreach ($verifiedServices as $service) {
            if (! is_array($service) || empty($service['name'])) {
                continue;
            }
            $verifiedByName[mb_strtolower(trim((string) $service['name']))] = [
                'name' => trim((string) $service['name']),
                'price' => $this->nullableString($service['price'] ?? null),
                'description' => $this->nullableString($service['description'] ?? null),
            ];
        }

        if (empty($verifiedByName)) {
            return [];
        }

        $items = [];
        if (is_array($generatedItems)) {
            foreach ($generatedItems as $item) {
                if (! is_array($item) || empty($item['name'])) {
                    continue;
                }
                $key = mb_strtolower(trim((string) $item['name']));
                if (! isset($verifiedByName[$key])) {
                    continue;
                }
                $verifiedItem = $verifiedByName[$key];
                $items[] = [
                    'name' => $verifiedItem['name'],
                    'price' => $verifiedItem['price'],
                    'description' => $verifiedItem['description'] ?? $this->nullableString($item['description'] ?? null),
                ];
            }
        }

        return ! empty($items) ? $items : array_values($verifiedByName);
    }

    /**
     * Normalize AI-chosen theme_color and layout_style with safe defaults.
     *
     * @return array{theme_color: string, layout_style: string}
     */
    private function normalizeDesignChoice(mixed $rawDesign): array
    {
        $design = is_array($rawDesign) ? $rawDesign : [];

        $theme = $this->nullableString($design['theme_color'] ?? null);
        $allowedThemes = array_keys(Business::THEME_PALETTES);
        $themeColor = $theme !== null && in_array(strtolower($theme), $allowedThemes, true)
            ? strtolower($theme)
            : 'sky';

        $layout = $this->nullableString($design['layout_style'] ?? null);
        $allowedLayouts = ['modern', 'minimal', 'editorial'];
        $layoutStyle = $layout !== null && in_array(strtolower($layout), $allowedLayouts, true)
            ? strtolower($layout)
            : 'modern';

        return [
            'theme_color' => $themeColor,
            'layout_style' => $layoutStyle,
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' || strtolower($trimmed) === 'null' ? null : $trimmed;
    }
}
