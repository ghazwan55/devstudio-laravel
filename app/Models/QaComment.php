<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaComment extends Model
{
    protected $table = 'qa_comments';

    protected $fillable = [
        'answer_id',
        'author',
        'body',
    ];

    public function answer(): BelongsTo
    {
        return $this->belongsTo(QaAnswer::class, 'answer_id');
    }
}
