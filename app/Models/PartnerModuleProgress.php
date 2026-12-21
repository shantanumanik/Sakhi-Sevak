<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerModuleProgress extends Model
{
    use HasFactory;

    protected $table = 'partner_module_progress';

    protected $fillable = [
        'user_id',
        'module_id',
        'is_watched',
        'quiz_score',
        'quiz_passed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_watched' => 'boolean',
            'quiz_score' => 'integer',
            'quiz_passed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(PartnerTrainingModule::class, 'module_id');
    }
}
