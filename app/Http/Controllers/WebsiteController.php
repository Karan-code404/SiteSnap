<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\BusinessAsset;
use App\Models\WebsiteSection;
use App\Services\GeminiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class WebsiteController extends Controller
{
    /**
     * Generate website sections strictly from verified business facts and redirect to the editor.
     */
    public function generate(Request $request, Business $business, GeminiService $geminiService): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        try {
            $geminiService->generateWebsiteSections($business);
        } catch (GeminiException $exception) {
            return redirect()
                ->route('businesses.verify', $business)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return redirect()
                ->route('businesses.verify', $business)
                ->with('error', 'Unable to generate website sections right now: '.$exception->getMessage());
        }

        if (! $business->is_published) {
            $business->update(['status' => Business::STATUS_READY]);
        }

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', 'Website generated from your verified business facts.');
    }

    /**
     * Display Step 4: Website Editor & Preview with ordered sections and photos.
     */
    public function editor(Request $request, Business $business): View
    {
        $this->authorizeBusiness($request, $business);
        $business->load(['sections', 'assets']);

        $sections = $business->sections->keyBy('section_key');
        $photos = $business->assets
            ->where('type', BusinessAsset::TYPE_PHOTO)
            ->values();

        return view('businesses.editor', [
            'business' => $business,
            'sections' => $sections,
            'photos' => $photos,
            'workflowBusiness' => $business,
            'workflowStep' => 4,
        ]);
    }

    /**
     * Validate and save manual edits to a single WebsiteSection.
     */
    public function updateSection(Request $request, Business $business, WebsiteSection $section): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);
        abort_if($section->business_id !== $business->id, 404);

        [$title, $content] = $this->validateAndBuildSectionPayload($request, $section->section_key);

        $section->update([
            'title' => $title,
            'content' => $content,
        ]);

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', "{$title} section updated.");
    }

    /**
     * Regenerate a single WebsiteSection using Gemini and optional user tone/instruction.
     */
    public function regenerateSection(
        Request $request,
        Business $business,
        WebsiteSection $section,
        GeminiService $geminiService,
    ): RedirectResponse {
        $this->authorizeBusiness($request, $business);
        abort_if($section->business_id !== $business->id, 404);

        $validated = $request->validate([
            'instruction' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $geminiService->regenerateSection(
                $business,
                $section,
                $validated['instruction'] ?? null
            );
        } catch (GeminiException $exception) {
            return redirect()
                ->route('businesses.editor', $business)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return redirect()
                ->route('businesses.editor', $business)
                ->with('error', 'Unable to regenerate section right now: '.$exception->getMessage());
        }

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', "{$updated->title} section regenerated with AI.");
    }

    /**
     * Publish the business website under a unique public slug.
     */
    public function publish(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:255'],
        ]);

        $rawSlug = isset($validated['slug']) ? trim($validated['slug']) : '';

        if ($rawSlug !== '') {
            $slug = Str::slug($rawSlug);
            if ($slug === '') {
                throw ValidationException::withMessages([
                    'slug' => 'Please enter a valid URL slug using letters, numbers, or hyphens.',
                ]);
            }

            $exists = Business::query()
                ->where('slug', $slug)
                ->where('id', '!=', $business->id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'slug' => 'That URL slug is already taken by another website.',
                ]);
            }
        } else {
            $slug = $business->slug;
            if (! is_string($slug) || trim($slug) === '') {
                $slug = $this->generateUniqueSlug($business);
            }
        }

        $business->update([
            'slug' => $slug,
            'is_published' => true,
            'status' => Business::STATUS_PUBLISHED,
        ]);

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', 'Your website is now published and live.');
    }

    /**
     * Unpublish a live website and return its status to ready.
     */
    public function unpublish(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        $business->update([
            'is_published' => false,
            'status' => Business::STATUS_READY,
        ]);

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', 'Website unpublished. The public URL is now offline.');
    }

    /**
     * Save the selected curated theme color into verified_data.
     */
    public function updateTheme(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        $validated = $request->validate([
            'theme_color' => ['required', 'string', Rule::in(array_keys(Business::THEME_PALETTES))],
        ]);

        $verifiedData = is_array($business->verified_data) ? $business->verified_data : [];
        $verifiedData['theme_color'] = $validated['theme_color'];
        $verifiedData['theme_manual_override'] = true;

        $business->update(['verified_data' => $verifiedData]);

        $label = Business::themePalette($validated['theme_color'])['label'];

        return redirect()
            ->route('businesses.editor', $business)
            ->with('status', "Site theme updated to {$label}.");
    }

    /**
     * Render the standalone public website for a published business slug.
     */
    public function publicSite(string $slug): View
    {
        $business = Business::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with(['sections', 'assets'])
            ->firstOrFail();

        $sections = $business->sections->keyBy('section_key');
        $photos = $business->assets
            ->where('type', BusinessAsset::TYPE_PHOTO)
            ->values();

        return view('site.public', [
            'business' => $business,
            'sections' => $sections,
            'photos' => $photos,
        ]);
    }

    /**
     * Ensure the authenticated user owns the target business record.
     */
    private function authorizeBusiness(Request $request, Business $business): void
    {
        abort_if((int) $business->user_id !== (int) $request->user()->id, 403);
    }

    /**
     * Validate and build [title, content] based on the section key.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function validateAndBuildSectionPayload(Request $request, string $sectionKey): array
    {
        if ($sectionKey === WebsiteSection::SECTION_HERO) {
            $validated = $request->validate([
                'headline' => ['required', 'string', 'max:255'],
                'subheadline' => ['nullable', 'string', 'max:1000'],
                'cta_text' => ['nullable', 'string', 'max:100'],
            ]);

            return [
                'Hero',
                [
                    'headline' => trim($validated['headline']),
                    'subheadline' => $this->nullableTrim($validated['subheadline'] ?? null),
                    'cta_text' => $this->nullableTrim($validated['cta_text'] ?? null),
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_ABOUT) {
            $validated = $request->validate([
                'heading' => ['required', 'string', 'max:255'],
                'story' => ['nullable', 'string', 'max:5000'],
                'highlights_text' => ['nullable', 'string', 'max:3000'],
            ]);

            $heading = trim($validated['heading']);

            return [
                $heading,
                [
                    'heading' => $heading,
                    'story' => $this->nullableTrim($validated['story'] ?? null),
                    'highlights' => $this->splitNonEmptyLines($validated['highlights_text'] ?? null),
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_SERVICES) {
            $validated = $request->validate([
                'heading' => ['required', 'string', 'max:255'],
                'items' => ['nullable', 'array'],
                'items.*.name' => ['nullable', 'string', 'max:255'],
                'items.*.price' => ['nullable', 'string', 'max:100'],
                'items.*.description' => ['nullable', 'string', 'max:1000'],
            ]);

            $heading = trim($validated['heading']);
            $items = [];

            foreach ($validated['items'] ?? [] as $item) {
                $name = $this->nullableTrim($item['name'] ?? null);
                if ($name === null) {
                    continue;
                }
                $items[] = [
                    'name' => $name,
                    'price' => $this->nullableTrim($item['price'] ?? null),
                    'description' => $this->nullableTrim($item['description'] ?? null),
                ];
            }

            return [
                $heading,
                [
                    'heading' => $heading,
                    'items' => $items,
                ],
            ];
        }

        if ($sectionKey === WebsiteSection::SECTION_GALLERY) {
            $validated = $request->validate([
                'heading' => ['required', 'string', 'max:255'],
                'caption' => ['nullable', 'string', 'max:1000'],
            ]);

            $heading = trim($validated['heading']);

            return [
                $heading,
                [
                    'heading' => $heading,
                    'caption' => $this->nullableTrim($validated['caption'] ?? null),
                ],
            ];
        }

        $validated = $request->validate([
            'heading' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'hours' => ['nullable', 'string', 'max:255'],
            'social_links_text' => ['nullable', 'string', 'max:3000'],
        ]);

        $socialLinks = $this->splitNonEmptyLines($validated['social_links_text'] ?? null);
        foreach ($socialLinks as $index => $link) {
            if (filter_var($link, FILTER_VALIDATE_URL) === false) {
                $lineNumber = $index + 1;
                throw ValidationException::withMessages([
                    'social_links_text' => "Social link on line {$lineNumber} must be a valid URL.",
                ]);
            }
        }

        $heading = trim($validated['heading']);

        return [
            $heading,
            [
                'heading' => $heading,
                'phone' => $this->nullableTrim($validated['phone'] ?? null),
                'email' => $this->nullableTrim($validated['email'] ?? null),
                'address' => $this->nullableTrim($validated['address'] ?? null),
                'hours' => $this->nullableTrim($validated['hours'] ?? null),
                'social_links' => array_values(array_unique($socialLinks)),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function splitNonEmptyLines(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $result[] = $trimmed;
            }
        }

        return $result;
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function generateUniqueSlug(Business $business): string
    {
        $baseSlug = Str::slug("{$business->name} {$business->city}");
        if ($baseSlug === '') {
            $baseSlug = 'business';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (Business::query()->where('slug', $candidate)->where('id', '!=', $business->id)->exists()) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }
}
