<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'content_json',
        'cover_image',
        'category',
        'author',
        'tags',
        'published',
        'published_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'content_json' => 'array',
        'published' => 'boolean',
        'published_at' => 'datetime',
    ];
}
