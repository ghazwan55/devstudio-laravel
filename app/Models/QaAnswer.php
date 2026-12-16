<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaAnswer extends Model
{
    protected $table = 'qa_answers';

    protected $fillable = [
        'question_id',
        'author',
        'body',
        'upvotes',
        'downvotes',
    ];

    protected $casts = [
        'upvotes' => 'integer',
        'downvotes' => 'integer',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(QaQuestion::class, 'question_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(QaComment::class, 'answer_id')->orderBy('created_at');
    }
}
