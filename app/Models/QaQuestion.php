<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaQuestion extends Model
{
    protected $table = 'qa_questions';

    protected $fillable = [
        'title',
        'description',
        'author',
        'category',
        'tags',
        'views',
        'upvotes',
        'downvotes',
        'is_demo',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_demo' => 'boolean',
        'views' => 'integer',
        'upvotes' => 'integer',
        'downvotes' => 'integer',
    ];

    public function answers(): HasMany
    {
        return $this->hasMany(QaAnswer::class, 'question_id')->orderBy('created_at');
    }
}
