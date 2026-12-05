<?php

namespace App\Models;

use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'city',
    'slug',
    'status',
    'raw_inputs',
    'verified_data',
    'conflicts',
    'is_published',
])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_NEEDS_CLARIFICATION = 'needs_clarification';

    public const STATUS_READY = 'ready';

    public const STATUS_PUBLISHED = 'published';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_NEEDS_CLARIFICATION,
        self::STATUS_READY,
        self::STATUS_PUBLISHED,
    ];

    /** @var array<string, array{label: string, accent: string, hover: string, tint: string, border: string}> */
    public const THEME_PALETTES = [
        'sky' => [
            'label' => 'Sky Blue',
            'accent' => '#0284C7',
            'hover' => '#0369A1',
            'tint' => '#E0F2FE',
            'border' => '#BAE6FD',
        ],
        'emerald' => [
            'label' => 'Forest Emerald',
            'accent' => '#059669',
            'hover' => '#047857',
            'tint' => '#D1FAE5',
            'border' => '#A7F3D0',
        ],
        'indigo' => [
            'label' => 'Royal Indigo',
            'accent' => '#4F46E5',
            'hover' => '#4338CA',
            'tint' => '#EEF2FF',
            'border' => '#C7D2FE',
        ],
        'amber' => [
            'label' => 'Warm Amber',
            'accent' => '#D97706',
            'hover' => '#B45309',
            'tint' => '#FEF3C7',
            'border' => '#FDE68A',
        ],
        'rose' => [
            'label' => 'Modern Rose',
            'accent' => '#E11D48',
            'hover' => '#BE123C',
            'tint' => '#FFE4E6',
            'border' => '#FECDD3',
        ],
    ];

    /**
     * Resolve the curated color palette for a generated business website.
     *
     * @return array{label: string, accent: string, hover: string, tint: string, border: string}
     */
    public static function themePalette(?string $key): array
    {
        if (is_string($key) && isset(self::THEME_PALETTES[$key])) {
            return self::THEME_PALETTES[$key];
        }

        return self::THEME_PALETTES['sky'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw_inputs' => 'array',
            'verified_data' => 'array',
            'conflicts' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Get the owner of this business.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the uploaded assets belonging to the business.
     *
     * @return HasMany<BusinessAsset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(BusinessAsset::class);
    }

    /**
     * Get the generated website sections ordered for display.
     *
     * @return HasMany<WebsiteSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order');
    }
}
