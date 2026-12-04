<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\BusinessAsset;
use App\Services\GeminiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class WebsiteController extends Controller
{
    /**
     * Generate website sections strictly from verified business facts and redirect to the editor.
     */
    public function generate(Business $business, GeminiService $geminiService): RedirectResponse
    {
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
    public function editor(Business $business): View
    {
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
}
