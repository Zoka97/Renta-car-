<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['quiz_id', 'score', 'total', 'ip_hash'];
}
