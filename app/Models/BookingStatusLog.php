<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class BookingStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'from_status',
        'to_status',
        'changed_by',
        'notes',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function save(array $options = [])
    {
        try {
            return parent::save($options);
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'changed_by')) {
                $changedByVal = $this->attributes['changed_by'] ?? null;
                unset($this->attributes['changed_by']);

                // Try with user_id if the table has user_id instead
                try {
                    $this->attributes['user_id'] = $changedByVal;

                    return parent::save($options);
                } catch (QueryException $e2) {
                    unset($this->attributes['user_id']);
                    try {
                        return parent::save($options);
                    } catch (\Throwable $e3) {
                        Log::warning('BookingStatusLog save failed: '.$e3->getMessage());

                        return false;
                    }
                }
            }

            Log::warning('BookingStatusLog save failed: '.$e->getMessage());

            return false;
        }
    }
}
