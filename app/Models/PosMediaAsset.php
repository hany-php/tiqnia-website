<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'media_id',
    'media_uuid',
    'entity_type',
    'entity_id',
    'entity_sync_uuid',
    'spatie_media_id',
    'role',
    'sort_order',
    'source_sha256',
    'stored_sha256',
    'mime_type',
    'size_bytes',
    'disk',
    'relative_path',
    'deleted_at',
])]
class PosMediaAsset extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'spatie_media_id' => 'integer',
            'sort_order' => 'integer',
            'size_bytes' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function spatieMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'spatie_media_id');
    }
}
