<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prediction extends Model
{
    protected $fillable = [
        'news_text',
        'headline',
        'subject',
        'label',
        'confidence',
        'probabilities',
        'content_hash',
        'word_count',
        'inference_ms',
        'cached',
        'verdict_strength',
    ];

    protected function casts(): array
    {
        return [
            'probabilities' => 'array',
            'confidence' => 'float',
            'cached' => 'bool',
            'inference_ms' => 'float',
        ];
    }

}
