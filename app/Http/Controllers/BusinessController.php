<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Models\Business;
use App\Models\BusinessAsset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class BusinessController extends Controller
{
    /**
     * Show the business creation form and recent websites list.
     */
    public function create(): View
    {
        $recentBusinesses = Business::query()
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
     * Display the saved business inputs and uploaded assets for Stage 2 review.
     */
    public function review(Business $business): View
    {
        $business->load('assets');

        return view('businesses.review', [
            'business' => $business,
        ]);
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
