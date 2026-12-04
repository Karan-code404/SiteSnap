<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessAsset;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;
use Throwable;

class FileExtractionService
{
    public const NO_TEXT_PDF_FLAG = '[No selectable text found — PDF appears to be scanned or image-based.]';

    public const IMAGE_PRICE_LIST_NOTE = '[Image price list uploaded — plain text extraction skipped.]';

    public function __construct(
        private readonly Parser $parser = new Parser,
    ) {}

    /**
     * Extract text from all PDF and price-list assets belonging to the business.
     */
    public function extractForBusiness(Business $business): void
    {
        $assets = $business->assets()
            ->whereIn('type', [BusinessAsset::TYPE_PDF, BusinessAsset::TYPE_PRICE_LIST])
            ->get();

        foreach ($assets as $asset) {
            $extractedText = $this->extractAssetText($asset);
            $asset->update(['extracted_text' => $extractedText]);
        }
    }

    /**
     * Extract readable text for a single uploaded asset without crashing on malformed or scanned files.
     */
    private function extractAssetText(BusinessAsset $asset): string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($asset->file_path)) {
            return '[File could not be located on storage disk.]';
        }

        $extension = strtolower(pathinfo($asset->original_name, PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = strtolower(pathinfo($asset->file_path, PATHINFO_EXTENSION));
        }

        if ($asset->type === BusinessAsset::TYPE_PDF || $extension === 'pdf') {
            return $this->extractPdfText($disk->path($asset->file_path));
        }

        if ($asset->type === BusinessAsset::TYPE_PRICE_LIST) {
            if (in_array($extension, ['txt', 'csv'], true)) {
                $content = $disk->get($asset->file_path);

                return $this->normalizeText($content ?? '') ?: '[Uploaded price list file is empty.]';
            }

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return self::IMAGE_PRICE_LIST_NOTE;
            }
        }

        return '[Unsupported file format for text extraction.]';
    }

    /**
     * Parse text from a PDF file using smalot/pdfparser and return a safe flag on empty or failed parses.
     */
    private function extractPdfText(string $absolutePath): string
    {
        try {
            $pdf = $this->parser->parseFile($absolutePath);
            $rawText = $pdf->getText();
            $normalized = $this->normalizeText($rawText);

            if ($normalized === '') {
                return self::NO_TEXT_PDF_FLAG;
            }

            return $normalized;
        } catch (Throwable $exception) {
            return "[Could not extract text from PDF: {$exception->getMessage()}]";
        }
    }

    /**
     * Collapse excessive whitespace while preserving line breaks cleanly.
     */
    private function normalizeText(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            $trimmed = trim((string) preg_replace('/[ \t]+/', ' ', $line));
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return implode("\n", $cleaned);
    }
}
