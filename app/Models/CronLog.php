<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CronLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_name',
        'items_processed',
        'status', // success, failed
        'error_message',
        'details',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'items_processed' => 'integer',
            'details' => 'array',
            'executed_at' => 'datetime',
        ];
    }
}
