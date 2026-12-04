<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use App\Models\Business;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiService
{
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private const REQUEST_TIMEOUT_SECONDS = 30;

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
        $apiKey = trim((string) config('services.gemini.api_key'));
        if ($apiKey === '') {
            throw new GeminiException('GEMINI_API_KEY is not configured. Add a valid Gemini API key in your .env file before analyzing.');
        }

        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash'));
        if ($model === '') {
            $model = 'gemini-2.5-flash';
        }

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

        $responseData = $this->callGemini($model, $apiKey, $payload);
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
        $endpoint = self::API_BASE_URL.'/'.rawurlencode($model).':generateContent';

        try {
            $response = Http::timeout(self::REQUEST_TIMEOUT_SECONDS)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new GeminiException('Gemini API request timed out or could not connect. Please try again in a moment.', 0, $exception);
        } catch (Throwable $exception) {
            throw new GeminiException('Unexpected error while contacting Gemini API: '.$exception->getMessage(), 0, $exception);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new GeminiException('Gemini API rejected the API key. Check GEMINI_API_KEY in your .env file.');
        }

        if ($response->status() === 429) {
            throw new GeminiException('Gemini API rate limit reached. Please wait a moment and try again.');
        }

        if ($response->failed()) {
            $apiMessage = $response->json('error.message');
            $detail = is_string($apiMessage) && $apiMessage !== '' ? $apiMessage : "HTTP {$response->status()}";

            throw new GeminiException("Gemini API request failed: {$detail}");
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new GeminiException('Gemini API returned an invalid response payload.');
        }

        return $json;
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

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' || strtolower($trimmed) === 'null' ? null : $trimmed;
    }
}
