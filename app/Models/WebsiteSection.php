<?php

namespace App\Models;

use Database\Factories\WebsiteSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'business_id',
    'section_key',
    'title',
    'content',
    'sort_order',
])]
class WebsiteSection extends Model
{
    /** @use HasFactory<WebsiteSectionFactory> */
    use HasFactory;

    public const SECTION_HERO = 'hero';

    public const SECTION_ABOUT = 'about';

    public const SECTION_SERVICES = 'services';

    public const SECTION_GALLERY = 'gallery';

    public const SECTION_CONTACT = 'contact';

    /** @var list<string> */
    public const SECTION_KEYS = [
        self::SECTION_HERO,
        self::SECTION_ABOUT,
        self::SECTION_SERVICES,
        self::SECTION_GALLERY,
        self::SECTION_CONTACT,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the business that owns this website section.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
