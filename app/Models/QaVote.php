<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QaVote extends Model
{
    protected $table = 'qa_votes';

    protected $fillable = [
        'voter_key',
        'votable_type',
        'votable_id',
        'direction',
    ];
}
