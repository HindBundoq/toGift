<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSustainabilityClaim extends Model
{
    public const BADGES = [
        'eco_friendly' => ['label' => 'Eco-friendly practices', 'icon' => 'tree'],
        'cruelty_free' => ['label' => 'Cruelty-free products', 'icon' => 'heart'],
        'recyclable_packaging' => ['label' => 'Recyclable packaging', 'icon' => 'recycle'],
    ];

    protected $fillable = ['badge', 'evidence'];

    protected $hidden = ['evidence', 'reviewed_by'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
