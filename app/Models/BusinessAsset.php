<?php

namespace App\Models;

use Database\Factories\BusinessAssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'business_id',
    'type',
    'file_path',
    'original_name',
    'extracted_text',
])]
class BusinessAsset extends Model
{
    /** @use HasFactory<BusinessAssetFactory> */
    use HasFactory;

    public const TYPE_PDF = 'pdf';

    public const TYPE_PRICE_LIST = 'price_list';

    public const TYPE_PHOTO = 'photo';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_PDF,
        self::TYPE_PRICE_LIST,
        self::TYPE_PHOTO,
    ];

    /**
     * Get the business that owns this asset.
     *
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
