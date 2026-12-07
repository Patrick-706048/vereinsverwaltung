<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackEreignis extends Model
{
    protected $table = 'feedback_ereignisse';

    public $timestamps = false;

    protected $fillable = ['feedback_id', 'quelle', 'aktion', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }
}
