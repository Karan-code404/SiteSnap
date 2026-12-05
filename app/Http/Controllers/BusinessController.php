<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Http\Requests\StoreBusinessRequest;
use App\Models\Business;
use App\Models\BusinessAsset;
use App\Services\FileExtractionService;
use App\Services\GeminiService;
use App\Services\LinkScraperService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class BusinessController extends Controller
{
    /**
     * List all submitted business websites belonging to the authenticated user.
     */
    public function index(Request $request): View
    {
        $businesses = Business::query()
            ->where('user_id', $request->user()->id)
            ->withCount(['assets', 'sections'])
            ->latest()
            ->get();

        $summary = [
            'total' => $businesses->count(),
            'published' => $businesses->where('is_published', true)->count(),
            'needs_review' => $businesses->whereIn('status', [
                Business::STATUS_DRAFT,
                Business::STATUS_NEEDS_CLARIFICATION,
            ])->count(),
        ];

        return view('businesses.index', [
            'businesses' => $businesses,
            'summary' => $summary,
        ]);
    }

    /**
     * Show the business creation form and recent websites list for the authenticated user.
     */
    public function create(Request $request): View
    {
        $recentBusinesses = Business::query()
            ->where('user_id', $request->user()->id)
            ->withCount('assets')
            ->latest()
            ->take(10)
            ->get();

        return view('businesses.create', [
            'recentBusinesses' => $recentBusinesses,
        ]);
    }

    /**
     * Validate and persist a new business submission with uploaded assets.
     */
    public function store(StoreBusinessRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        try {
            $business = DB::transaction(function () use ($request, $validated, &$storedPaths): Business {
                $business = Business::create([
                    'user_id' => $request->user()->id,
                    'name' => trim($validated['name']),
                    'city' => trim($validated['city']),
                    'slug' => $this->generateUniqueSlug($validated['name'], $validated['city']),
                    'status' => Business::STATUS_DRAFT,
                    'raw_inputs' => [
                        'google_business_url' => $validated['google_business_url'] ?? null,
                        'social_links' => $request->parsedSocialLinks(),
                        'notes' => isset($validated['notes']) && trim($validated['notes']) !== ''
                            ? trim($validated['notes'])
                            : null,
                        'design_preference' => isset($validated['design_preference']) && trim($validated['design_preference']) !== ''
                            ? trim($validated['design_preference'])
                            : null,
                    ],
                    'verified_data' => [],
                    'conflicts' => null,
                    'is_published' => false,
                ]);

                $storedPaths = $this->storeUploadedAssets($request, $business);

                return $business;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('businesses.review', $business)
            ->with('status', 'Business details and files saved as draft.');
    }

    /**
     * Display the saved business inputs, extracted sources, and uploaded assets.
     */
    public function review(Request $request, Business $business): View
    {
        $this->authorizeBusiness($request, $business);
        $business->load('assets');

        return view('businesses.review', [
            'business' => $business,
            'workflowBusiness' => $business,
            'workflowStep' => 2,
        ]);
    }

    /**
     * Run PDF/file text extraction and link scraping for the business.
     */
    public function extract(
        Request $request,
        Business $business,
        FileExtractionService $fileExtractionService,
        LinkScraperService $linkScraperService,
    ): RedirectResponse {
        $this->authorizeBusiness($request, $business);

        $fileExtractionService->extractForBusiness($business);
        $linkScraperService->scrapeForBusiness($business);

        return redirect()
            ->route('businesses.review', $business)
            ->with('status', 'Source extraction completed. Review extracted text and any blocked links below.');
    }

    /**
     * Save pasted manual fallback details for a blocked URL.
     */
    public function saveManualFallback(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'manual_text' => ['required', 'string', 'max:20000'],
        ]);

        $url = trim($validated['url']);
        $manualText = trim($validated['manual_text']);

        $rawInputs = $business->raw_inputs ?? [];
        $scrapeResults = $rawInputs['scrape_results'] ?? [];
        $updated = false;

        foreach ($scrapeResults as $index => $item) {
            if (is_array($item) && ($item['url'] ?? null) === $url) {
                $scrapeResults[$index]['manual_text'] = $manualText;
                $updated = true;
                break;
            }
        }

        if (! $updated) {
            $scrapeResults[] = [
                'url' => $url,
                'status' => 'blocked',
                'title' => null,
                'extracted_text' => null,
                'reason' => 'Manual fallback provided by user.',
                'manual_text' => $manualText,
            ];
        }

        $rawInputs['scrape_results'] = $scrapeResults;
        $business->update(['raw_inputs' => $rawInputs]);

        return redirect()
            ->route('businesses.review', $business)
            ->with('status', "Saved manual details for {$url}.");
    }

    /**
     * Run the 2-step Gemini web search + Golden Rule fact reconciliation pipeline.
     */
    public function analyze(Request $request, Business $business, GeminiService $geminiService): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        try {
            $analysis = $geminiService->analyzeBusiness($business);
        } catch (GeminiException $exception) {
            return redirect()
                ->route('businesses.review', $business)
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return redirect()
                ->route('businesses.review', $business)
                ->with('error', 'Unable to analyze sources right now: '.$exception->getMessage());
        }

        $hasClarifications = ! empty($analysis['possible_matches'])
            || ! empty($analysis['conflicts'])
            || ! empty($analysis['missing_questions']);

        $verifiedFacts = $analysis['verified_facts'];
        foreach (['theme_color', 'theme_manual_override', 'layout_style'] as $preservedKey) {
            if (isset($business->verified_data[$preservedKey])) {
                $verifiedFacts[$preservedKey] = $business->verified_data[$preservedKey];
            }
        }

        $business->update([
            'verified_data' => $verifiedFacts,
            'conflicts' => [
                'possible_matches' => $analysis['possible_matches'],
                'conflicts' => $analysis['conflicts'],
                'missing_questions' => $analysis['missing_questions'],
            ],
            'status' => $hasClarifications
                ? Business::STATUS_NEEDS_CLARIFICATION
                : Business::STATUS_READY,
        ]);

        return redirect()
            ->route('businesses.verify', $business)
            ->with('status', $hasClarifications
                ? 'AI analysis complete. Please review and resolve the items below.'
                : 'AI analysis complete. All facts verified with no conflicts.');
    }

    /**
     * Show Step 3: Verify & Resolve screen.
     */
    public function showVerify(Request $request, Business $business): View
    {
        $this->authorizeBusiness($request, $business);

        return view('businesses.verify', [
            'business' => $business,
            'workflowBusiness' => $business,
            'workflowStep' => 3,
        ]);
    }

    /**
     * Merge user match selection, conflict resolutions, and missing-field answers into verified_data.
     */
    public function verify(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        $validated = $request->validate([
            'selected_match' => ['nullable', 'integer', 'min:0'],
            'conflict_choices' => ['nullable', 'array'],
            'conflict_choices.*' => ['nullable', 'string', 'max:2000'],
            'conflict_custom' => ['nullable', 'array'],
            'conflict_custom.*' => ['nullable', 'string', 'max:2000'],
            'missing_answers' => ['nullable', 'array'],
            'missing_answers.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $verifiedData = is_array($business->verified_data) ? $business->verified_data : [];
        $conflictsPayload = is_array($business->conflicts) ? $business->conflicts : [];

        $possibleMatches = $conflictsPayload['possible_matches'] ?? [];
        if (isset($validated['selected_match']) && isset($possibleMatches[(int) $validated['selected_match']])) {
            $match = $possibleMatches[(int) $validated['selected_match']];
            $verifiedData['selected_match'] = $match;
            if (! empty($match['name'])) {
                $verifiedData['business_name'] = $match['name'];
            }
            if (! empty($match['address']) && empty($verifiedData['address'])) {
                $verifiedData['address'] = $match['address'];
            }
        }

        $conflictChoices = $validated['conflict_choices'] ?? [];
        $conflictCustom = $validated['conflict_custom'] ?? [];

        foreach ($conflictsPayload['conflicts'] ?? [] as $conflict) {
            if (! is_array($conflict) || empty($conflict['field'])) {
                continue;
            }
            $field = (string) $conflict['field'];
            $choice = $conflictChoices[$field] ?? null;
            $customValue = isset($conflictCustom[$field]) ? trim((string) $conflictCustom[$field]) : '';

            if ($choice === '__custom__') {
                if ($customValue !== '') {
                    $verifiedData[$field] = $customValue;
                }
            } elseif (is_string($choice) && trim($choice) !== '') {
                $verifiedData[$field] = trim($choice);
            } elseif ($customValue !== '') {
                $verifiedData[$field] = $customValue;
            }
        }

        $missingAnswers = $validated['missing_answers'] ?? [];
        foreach ($conflictsPayload['missing_questions'] ?? [] as $question) {
            if (! is_array($question) || empty($question['field'])) {
                continue;
            }
            $field = (string) $question['field'];
            $answer = isset($missingAnswers[$field]) ? trim((string) $missingAnswers[$field]) : '';

            if ($answer !== '') {
                $verifiedData[$field] = $answer;
            }
        }

        $business->update([
            'verified_data' => $verifiedData,
            'conflicts' => null,
            'status' => Business::STATUS_READY,
        ]);

        return redirect()
            ->route('businesses.verify', $business)
            ->with('status', 'All verified facts have been saved. Your website is ready to build.');
    }

    /**
     * Delete a business project and its uploaded storage directory.
     */
    public function destroy(Request $request, Business $business): RedirectResponse
    {
        $this->authorizeBusiness($request, $business);

        Storage::disk('public')->deleteDirectory("businesses/{$business->id}");
        $business->delete();

        return redirect()
            ->route('businesses.index')
            ->with('status', 'Website deleted successfully.');
    }

    /**
     * Ensure the authenticated user owns the target business record.
     */
    private function authorizeBusiness(Request $request, Business $business): void
    {
        abort_if((int) $business->user_id !== (int) $request->user()->id, 403);
    }

    /**
     * Store uploaded files by asset type and create BusinessAsset records.
     *
     * @return list<string>
     */
    private function storeUploadedAssets(StoreBusinessRequest $request, Business $business): array
    {
        $assetInputs = [
            'pdfs' => BusinessAsset::TYPE_PDF,
            'price_lists' => BusinessAsset::TYPE_PRICE_LIST,
            'photos' => BusinessAsset::TYPE_PHOTO,
        ];

        $storedPaths = [];

        foreach ($assetInputs as $inputName => $type) {
            if (! $request->hasFile($inputName)) {
                continue;
            }

            $files = $request->file($inputName);
            if (! is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $path = $file->store("businesses/{$business->id}/{$type}", 'public');
                if ($path === false) {
                    continue;
                }

                $storedPaths[] = $path;

                $business->assets()->create([
                    'type' => $type,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }
        }

        return $storedPaths;
    }

    /**
     * Generate a unique URL-friendly slug from the business name and city.
     */
    private function generateUniqueSlug(string $name, string $city): string
    {
        $baseSlug = Str::slug("{$name} {$city}");
        if ($baseSlug === '') {
            $baseSlug = 'business';
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (Business::query()->where('slug', $candidate)->exists()) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }
}
