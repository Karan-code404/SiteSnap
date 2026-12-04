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
