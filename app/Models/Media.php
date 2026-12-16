<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    public const MAX_ALT = 300;

    public const MAX_CAPTION = 500;

    public const MAX_DISPLAY_NAME = 180;

    public const MAX_FOLDER = 120;

    protected $table = 'media';

    protected $fillable = [
        'public_id',
        'url',
        'secure_url',
        'original_filename',
        'display_name',
        'format',
        'resource_type',
        'bytes',
        'width',
        'height',
        'alt_text',
        'caption',
        'folder',
        'uploaded_by',
    ];

    protected $casts = [
        'bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'uploaded_by' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by');
    }
}
