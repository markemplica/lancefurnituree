<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = ['user_id', 'recommendation_id', 'role', 'message', 'gemini_used', 'ai_source', 'feedback_helpful', 'product_ids', 'product_cards_are_alternatives', 'show_product_cards'];

    protected function casts(): array
    {
        return [
            'gemini_used' => 'boolean',
            'feedback_helpful' => 'boolean',
            'product_ids' => 'array',
            'product_cards_are_alternatives' => 'boolean',
            'show_product_cards' => 'boolean',
        ];
    }
}
