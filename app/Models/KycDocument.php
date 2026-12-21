<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'document_type', // aadhaar, pan, driving_license, trade_certificate
        'document_number',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'status', // pending, approved, rejected
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'document_number' => 'encrypted',
            'file_size' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
