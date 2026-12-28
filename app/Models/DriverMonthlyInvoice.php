<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DriverMonthlyInvoice extends Model
{
    public const UNPAID = 'unpaid';

    public const PAID = 'paid';

    protected $fillable = [
        'invoice_number',
        'driver_id',
        'month',
        'driver_name',
        'driver_phone',
        'driver_email',
        'total_trips',
        'total_km',
        'per_km_rate',
        'total_payment',
        'status',
        'paid_at',
        'paid_by',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'total_trips' => 'integer',
            'total_km' => 'float',
            'per_km_rate' => 'float',
            'total_payment' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function monthLabel(): string
    {
        return Carbon::createFromFormat('Y-m', $this->month)->format('F Y');
    }

    public function formattedPayment(): string
    {
        return 'PKR ' . number_format((float) $this->total_payment, 2);
    }

    public function statusLabel(): string
    {
        return $this->isPaid() ? 'Paid' : 'Unpaid';
    }
}
