<?php

namespace App\Models;

use App\Models\Concerns\CompatibilityPolyfill;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use CompatibilityPolyfill;
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'image',
        'sort_order',
        'is_active',
        'supports_subscription',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'supports_subscription' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->where('is_active', true);
    }

    public function allServices(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
