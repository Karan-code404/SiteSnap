<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class LinkScraperService
{
    private const MAX_SNIPPET_LENGTH = 3000;

    private const REQUEST_TIMEOUT_SECONDS = 10;

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    /** @var list<string> */
    private const STRONG_BLOCK_PHRASES = [
        'log in to instagram',
        'login • instagram',
        'log in to facebook',
        'log in or sign up',
        'you must log in to continue',
        'you must log in',
        'join instagram',
        'sign in to continue',
        'verify you are human',
        'checking your browser before accessing',
        'attention required! | cloudflare',
        'unusual traffic from your computer network',
        'enable javascript and cookies to continue',
    ];

    /**
     * Scrape all configured URLs for the business and store structured results in raw_inputs['scrape_results'].
     */
    public function scrapeForBusiness(Business $business): void
    {
        $rawInputs = $business->raw_inputs ?? [];
        $existingResults = $this->indexExistingResults($rawInputs['scrape_results'] ?? []);
        $urls = $this->collectUrls($rawInputs);

        $results = [];

        foreach ($urls as $url) {
            $existingManualText = $existingResults[$url]['manual_text'] ?? null;
            $scraped = $this->scrapeUrl($url);
            $scraped['manual_text'] = $existingManualText;
            $results[] = $scraped;
        }

        $rawInputs['scrape_results'] = $results;
        $business->update(['raw_inputs' => $rawInputs]);
    }

    /**
     * Fetch a single URL and return a structured result without throwing unhandled exceptions.
     *
     * @return array{url: string, status: string, title: ?string, extracted_text: ?string, reason: ?string}
     */
    public function scrapeUrl(string $url): array
    {
        try {
            $options = ['force_ip_resolve' => 'v4'];
            if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
                $options['curl'] = [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA];
            }

            $response = Http::timeout(self::REQUEST_TIMEOUT_SECONDS)
                ->withOptions($options)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get($url);

            if ($response->failed()) {
                return [
                    'url' => $url,
                    'status' => 'blocked',
                    'title' => null,
                    'extracted_text' => null,
                    'reason' => "Site blocked automated reading (HTTP {$response->status()}).",
                ];
            }

            $html = $response->body();
            if (trim($html) === '') {
                return [
                    'url' => $url,
                    'status' => 'blocked',
                    'title' => null,
                    'extracted_text' => null,
                    'reason' => 'Site returned an empty response.',
                ];
            }

            $extracted = $this->extractReadableContent($html);
            $blockReason = $this->detectBlockedContent(
                $url,
                $extracted['title'],
                $extracted['meta_description'],
                $extracted['body_text']
            );

            if ($blockReason !== null) {
                return [
                    'url' => $url,
                    'status' => 'blocked',
                    'title' => $extracted['title'],
                    'extracted_text' => null,
                    'reason' => $blockReason,
                ];
            }

            $combined = $this->formatCombinedSnippet(
                $extracted['title'],
                $extracted['meta_description'],
                $extracted['body_text']
            );

            return [
                'url' => $url,
                'status' => 'success',
                'title' => $extracted['title'],
                'extracted_text' => Str::limit($combined, self::MAX_SNIPPET_LENGTH, '...'),
                'reason' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'url' => $url,
                'status' => 'blocked',
                'title' => null,
                'extracted_text' => null,
                'reason' => 'Unable to reach site: '.Str::limit($exception->getMessage(), 120),
            ];
        }
    }

    /**
     * Collect unique non-empty URLs from google_business_url and social_links.
     *
     * @param  array<string, mixed>  $rawInputs
     * @return list<string>
     */
    private function collectUrls(array $rawInputs): array
    {
        $urls = [];

        $googleUrl = $rawInputs['google_business_url'] ?? null;
        if (is_string($googleUrl) && trim($googleUrl) !== '') {
            $urls[] = trim($googleUrl);
        }

        $socialLinks = $rawInputs['social_links'] ?? [];
        if (is_array($socialLinks)) {
            foreach ($socialLinks as $link) {
                if (is_string($link) && trim($link) !== '') {
                    $urls[] = trim($link);
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Index existing scrape results by URL so manual fallback entries are preserved across re-scans.
     *
     * @param  array<int, array<string, mixed>>  $results
     * @return array<string, array<string, mixed>>
     */
    private function indexExistingResults(array $results): array
    {
        $indexed = [];

        foreach ($results as $item) {
            if (is_array($item) && isset($item['url']) && is_string($item['url'])) {
                $indexed[$item['url']] = $item;
            }
        }

        return $indexed;
    }

    /**
     * Extract title, meta description, and visible body text from raw HTML.
     *
     * @return array{title: ?string, meta_description: ?string, body_text: string}
     */
    private function extractReadableContent(string $html): array
    {
        $title = null;
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches) === 1) {
            $decodedTitle = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $title = $decodedTitle !== '' ? $decodedTitle : null;
        }

        $metaDescription = null;
        if (
            preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $matches) === 1
            || preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/is', $html, $matches) === 1
            || preg_match('/<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']*)["\']/is', $html, $matches) === 1
        ) {
            $decodedMeta = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $metaDescription = $decodedMeta !== '' ? $decodedMeta : null;
        }

        $stripped = preg_replace([
            '/<script\b[^>]*>.*?<\/script>/is',
            '/<style\b[^>]*>.*?<\/style>/is',
            '/<noscript\b[^>]*>.*?<\/noscript>/is',
            '/<svg\b[^>]*>.*?<\/svg>/is',
        ], ' ', $html) ?? $html;

        if (preg_match('/<body\b[^>]*>(.*)<\/body>/is', $stripped, $bodyMatch) === 1) {
            $stripped = $bodyMatch[1];
        }

        $text = html_entity_decode(strip_tags($stripped), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return [
            'title' => $title,
            'meta_description' => $metaDescription,
            'body_text' => $text,
        ];
    }

    /**
     * Detect login walls, bot blocks, or empty JS shells.
     */
    private function detectBlockedContent(string $url, ?string $title, ?string $metaDescription, string $bodyText): ?string
    {
        $combinedLower = mb_strtolower(trim(($title ?? '').' '.($metaDescription ?? '').' '.$bodyText));

        foreach (self::STRONG_BLOCK_PHRASES as $phrase) {
            if (str_contains($combinedLower, $phrase)) {
                return 'Site blocked automated reading (login wall or bot protection detected).';
            }
        }

        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $isSocialHost = str_contains($host, 'instagram.com')
            || str_contains($host, 'facebook.com')
            || str_contains($host, 'linkedin.com');

        if ($isSocialHost && (str_contains($combinedLower, 'sign in') || str_contains($combinedLower, 'log in')) && mb_strlen($bodyText) < 600) {
            return 'Site blocked automated reading (social login wall).';
        }

        if (mb_strlen($bodyText) < 40 && mb_strlen((string) $metaDescription) < 25) {
            return 'Site returned an empty or JavaScript-only page with no readable content.';
        }

        return null;
    }

    /**
     * Format title, meta description, and body snippet into one clean text block.
     */
    private function formatCombinedSnippet(?string $title, ?string $metaDescription, string $bodyText): string
    {
        $parts = [];

        if ($title !== null) {
            $parts[] = "Title: {$title}";
        }

        if ($metaDescription !== null) {
            $parts[] = "Description: {$metaDescription}";
        }

        if ($bodyText !== '') {
            $parts[] = $bodyText;
        }

        return implode("\n\n", $parts);
    }
}
