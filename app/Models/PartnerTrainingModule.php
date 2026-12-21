<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerTrainingModule extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'description',
        'thumbnail_url',
        'video_url',
        'duration_minutes',
        'quiz_questions',
        'passing_score',
        'order',
        'is_mandatory',
    ];

    protected function casts(): array
    {
        return [
            'quiz_questions' => 'array',
            'duration_minutes' => 'integer',
            'passing_score' => 'integer',
            'order' => 'integer',
            'is_mandatory' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(PartnerModuleProgress::class, 'module_id');
    }
}
