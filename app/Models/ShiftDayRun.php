<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftDayRun extends Model
{
    public const SCHEDULED = 'scheduled';
    public const STARTED = 'started';
    public const ARRIVED = 'arrived';
    public const SKIPPED = 'skipped';
    public const PICKED_UP = 'picked_up';
    public const DROPPED = 'dropped';
    public const COMPLETED = 'completed';
    public const ABSENT = 'absent';

    protected $fillable = [
        'pickup_request_id',
        'date',
        'status',
        'pickup_otp',
        'pickup_photo_path',
        'pickup_verified_at',
        'arrival_notified_at',
        'started_at',
        'arrived_at',
        'ended_at',
        'ended_by',
        'emergency_locked',
        'return_picked_at',
        'return_dropped_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'pickup_verified_at' => 'datetime',
            'arrival_notified_at' => 'datetime',
            'started_at' => 'datetime',
            'arrived_at' => 'datetime',
            'ended_at' => 'datetime',
            'emergency_locked' => 'boolean',
            'return_picked_at' => 'datetime',
            'return_dropped_at' => 'datetime',
        ];
    }

    public function pickupRequest(): BelongsTo
    {
        return $this->belongsTo(PickupRequest::class);
    }

    public function stopLogs(): HasMany
    {
        return $this->hasMany(ShiftDayStopLog::class);
    }

    /**
     * Return leg (school back home): pending, picked_up or dropped.
     */
    public function returnStatus(): string
    {
        if ($this->return_dropped_at) {
            return 'dropped';
        }

        return $this->return_picked_at ? 'picked_up' : 'pending';
    }

    public function photoUrl(): ?string
    {
        return public_storage_url($this->pickup_photo_path);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(bool $includeOtp = false): array
    {
        return [
            'id' => $this->id,
            'pickup_request_id' => $this->pickup_request_id,
            'date' => $this->date?->toDateString(),
            'status' => $this->status,
            'pickup_otp' => $includeOtp ? $this->pickup_otp : null,
            'pickup_photo_url' => $this->photoUrl(),
            'pickup_verified_at' => $this->pickup_verified_at?->toIso8601String(),
            'started_at' => $this->started_at?->toIso8601String(),
            'arrived_at' => $this->arrived_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'ended_by' => $this->ended_by,
            'emergency_locked' => (bool) $this->emergency_locked,
            'arrival_notified_at' => $this->arrival_notified_at?->toIso8601String(),
            'return_status' => $this->returnStatus(),
            'return_picked_at' => $this->return_picked_at?->toIso8601String(),
            'return_dropped_at' => $this->return_dropped_at?->toIso8601String(),
        ];
    }
}
