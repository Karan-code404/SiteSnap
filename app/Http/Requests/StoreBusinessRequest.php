<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBusinessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'google_business_url' => ['nullable', 'url', 'max:2048'],
            'social_links' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'design_preference' => ['nullable', 'string', 'max:1000'],
            'pdfs' => ['nullable', 'array'],
            'pdfs.*' => ['file', 'mimes:pdf', 'max:10240'],
            'price_lists' => ['nullable', 'array'],
            'price_lists.*' => ['file', 'mimes:pdf,txt,csv,jpg,jpeg,png', 'max:10240'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * Configure the validator instance to check each line of social_links.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach ($this->parsedSocialLinks() as $index => $link) {
                if (filter_var($link, FILTER_VALIDATE_URL) === false) {
                    $lineNumber = $index + 1;
                    $validator->errors()->add(
                        'social_links',
                        "Social link on line {$lineNumber} must be a valid URL (including https://)."
                    );
                }
            }
        });
    }

    /**
     * Parse newline-separated social URLs into a clean list.
     *
     * @return list<string>
     */
    public function parsedSocialLinks(): array
    {
        $raw = (string) $this->input('social_links', '');
        if (trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $cleaned = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return $cleaned;
    }
}
