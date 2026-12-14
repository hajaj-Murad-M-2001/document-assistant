<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentQuestion extends Model
{
    protected $fillable = ['question', 'answer'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}