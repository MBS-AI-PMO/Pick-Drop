<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PickupRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'service_type',
        'parent_id',
        'student_id',
        'city_id',
        'area_id',
        'drop_area_id',
        'pickup_point',
        'pickup_lat',
        'pickup_lng',
        'drop_point',
        'drop_lat',
        'drop_lng',
        'pickup_time',
        'drop_time',
        'days',
        'duration_months',
        'shift_start_date',
        'shift_end_date',
        'distance_km',
        'trip_count',
        'round_trip',
        'estimated_amount',
        'driver_monthly_rate',
        'driver_payout_amount',
        'driver_payout_status',
        'driver_payout_due_on',
        'driver_payout_paid_at',
        'payment_status',
        'status',
        'driver_id',
        'vehicle_id',
        'scheduled_date',
        'cancelled_at',
        'cancelled_by',
        'cancelled_by_role',
        'completed_at',
        'match_expires_at',
        'auto_assign_attempts',
        'assignment_source',
        'auto_renew',
        'renewal_status',
        'renewed_from_id',
        'last_delay_notified_on',
        'renewal_notified_at',
    ];

    protected $casts = [
        'days' => 'array',
        'pickup_lat' => 'float',
        'pickup_lng' => 'float',
        'drop_lat' => 'float',
        'drop_lng' => 'float',
        'distance_km' => 'float',
        'estimated_amount' => 'float',
        'driver_monthly_rate' => 'float',
        'driver_payout_amount' => 'float',
        'scheduled_date' => 'date',
        'shift_start_date' => 'date',
        'shift_end_date' => 'date',
        'driver_payout_due_on' => 'date',
        'cancelled_at' => 'datetime',
        'completed_at' => 'datetime',
        'driver_payout_paid_at' => 'datetime',
        'match_expires_at' => 'datetime',
        'auto_renew' => 'boolean',
        'round_trip' => 'boolean',
        'last_delay_notified_on' => 'date',
        'renewal_notified_at' => 'datetime',
    ];

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function dropArea()
    {
        return $this->belongsTo(Area::class, 'drop_area_id');
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driverRejections()
    {
        return $this->hasMany(DriverPickupRequestRejection::class);
    }

    public function stops()
    {
        return $this->hasMany(PickupRequestStop::class)->orderBy('sequence')->orderBy('scheduled_time');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function latestInvoice()
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function attendances()
    {
        return $this->hasMany(ShiftAttendance::class);
    }

    public function payrollBills()
    {
        return $this->hasMany(DriverPayrollBill::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function issues()
    {
        return $this->hasMany(IssueReport::class);
    }

    public function sosAlerts()
    {
        return $this->hasMany(SosAlert::class);
    }

    public function replacements()
    {
        return $this->hasMany(ShiftReplacement::class);
    }

    public function payrolls()
    {
        return $this->hasMany(DriverPayrollItem::class);
    }

    /**
     * Outbound (+ return when round trip): return swaps points —
     * evening pickup = morning drop, evening drop = morning pickup.
     *
     * @return array<string, mixed>
     */
    public function journeyApiArray(): array
    {
        $this->loadMissing('stops.area');
        $stops = $this->stops;

        if ($stops->isEmpty()) {
            $stops = collect();
        }

        $rows = $stops->values()->map(function (PickupRequestStop $stop) {
            $payload = $stop->toApiArray();
            $payload['leg'] = $stop->leg ?: 'outbound';
            $payload['action'] = $stop->isPickup()
                ? 'Pick up from ' . $stop->point
                : 'Drop at ' . $stop->point;
            $payload['virtual'] = false;

            return $payload;
        })->all();

        $roundTrip = $this->tripMode() === self::TRIP_ROUND;
        // Virtual return legs only for classic 1 pickup + 1 drop.
        if ($roundTrip && count($rows) === 2) {
            $outboundPickup = $rows[0]['type'] === PickupRequestStop::TYPE_PICKUP ? $rows[0] : $rows[1];
            $outboundDrop = $rows[0]['type'] === PickupRequestStop::TYPE_DROP ? $rows[0] : $rows[1];

            $returnLeaveTime = $outboundDrop['time'] ?? $this->formatTime($this->drop_time);
            $returnArriveTime = $this->estimateReturnArriveTime(
                $outboundPickup['time'] ?? $this->formatTime($this->pickup_time),
                $returnLeaveTime
            );

            $returnPickup = $outboundDrop;
            $returnPickup['id'] = null;
            $returnPickup['type'] = PickupRequestStop::TYPE_PICKUP;
            $returnPickup['leg'] = 'return';
            $returnPickup['sequence'] = 3;
            $returnPickup['name'] = 'Return pickup';
            $returnPickup['time'] = $returnLeaveTime;
            $returnPickup['action'] = 'Pick up from ' . ($outboundDrop['point'] ?? $this->drop_point)
                . ' (return — morning drop point)';
            $returnPickup['virtual'] = true;

            $returnDrop = $outboundPickup;
            $returnDrop['id'] = null;
            $returnDrop['type'] = PickupRequestStop::TYPE_DROP;
            $returnDrop['leg'] = 'return';
            $returnDrop['sequence'] = 4;
            $returnDrop['name'] = 'Return drop';
            $returnDrop['time'] = $returnArriveTime;
            $returnDrop['action'] = 'Drop at ' . ($outboundPickup['point'] ?? $this->pickup_point)
                . ' (return — morning pickup point)';
            $returnDrop['virtual'] = true;

            $rows[0]['leg'] = 'outbound';
            $rows[1]['leg'] = 'outbound';
            $rows[] = $returnPickup;
            $rows[] = $returnDrop;
        }

        return [
            'trip_mode' => $this->tripMode(),
            'round_trip' => $roundTrip,
            'rule' => $roundTrip
                ? 'Round trip: morning A to B, return B to A (pick up from the morning drop point, drop at the morning pickup point).'
                : 'One way: one direction only, no return.',
            'from' => [
                'point' => $this->pickup_point,
                'lat' => $this->pickup_lat,
                'lng' => $this->pickup_lng,
                'time' => $this->formatTime($this->pickup_time),
            ],
            'to' => [
                'point' => $this->drop_point,
                'lat' => $this->drop_lat,
                'lng' => $this->drop_lng,
                'time' => $this->formatTime($this->drop_time),
            ],
            'stops' => $rows,
        ];
    }

    private function estimateReturnArriveTime(?string $outboundPickupTime, ?string $outboundDropTime): ?string
    {
        if (!$outboundPickupTime || !$outboundDropTime) {
            return $outboundDropTime;
        }

        try {
            $start = \Illuminate\Support\Carbon::createFromFormat('H:i', substr($outboundPickupTime, 0, 5));
            $end = \Illuminate\Support\Carbon::createFromFormat('H:i', substr($outboundDropTime, 0, 5));
            $minutes = max(15, $start->diffInMinutes($end, false));
            if ($minutes < 0) {
                $minutes = 30;
            }

            return $end->copy()->addMinutes($minutes)->format('H:i');
        } catch (\Throwable) {
            return $outboundDropTime;
        }
    }

    public function renewedFrom()
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PENDING = 'pending_confirmation';
    public const PAYMENT_PAID = 'paid';

    public const SERVICE_BOTH = 'both';
    public const SERVICE_PICKUP_ONLY = 'pickup_only';
    public const SERVICE_DROP_ONLY = 'drop_only';

    public const TRIP_ROUND = 'round_trip';
    public const TRIP_ONE_WAY = 'one_way';

    /**
     * App-facing trip mode: round_trip or one_way.
     */
    public function tripMode(): string
    {
        if ($this->round_trip === false) {
            return self::TRIP_ONE_WAY;
        }

        return self::TRIP_ROUND;
    }

    public function tripModeLabel(): string
    {
        return $this->tripMode() === self::TRIP_ROUND
            ? 'Round trip'
            : 'One way (single side)';
    }

    /**
     * @return array<string, string>
     */
    public static function tripModeOptions(): array
    {
        return [
            self::TRIP_ROUND => 'Round trip',
            self::TRIP_ONE_WAY => 'One way (single side)',
        ];
    }

    public function resolvedServiceType(): string
    {
        $stored = strtolower(trim((string) ($this->service_type ?: '')));
        if (in_array($stored, [self::SERVICE_BOTH, self::SERVICE_PICKUP_ONLY, self::SERVICE_DROP_ONLY], true)) {
            return $stored;
        }

        return $this->serviceTypeFromStops();
    }

    public function serviceTypeFromStops(): string
    {
        $this->loadMissing('stops');
        $hasPickup = $this->stops->contains(fn (PickupRequestStop $stop) => $stop->isPickup());
        $hasDrop = $this->stops->contains(fn (PickupRequestStop $stop) => $stop->type === PickupRequestStop::TYPE_DROP);

        if ($hasPickup && $hasDrop) {
            return self::SERVICE_BOTH;
        }
        if ($hasPickup) {
            return self::SERVICE_PICKUP_ONLY;
        }
        if ($hasDrop) {
            return self::SERVICE_DROP_ONLY;
        }

        if (filled($this->pickup_point) && filled($this->drop_point)) {
            return self::SERVICE_BOTH;
        }
        if (filled($this->pickup_point)) {
            return self::SERVICE_PICKUP_ONLY;
        }
        if (filled($this->drop_point)) {
            return self::SERVICE_DROP_ONLY;
        }

        return self::SERVICE_BOTH;
    }

    public function isPickupOnly(): bool
    {
        return $this->resolvedServiceType() === self::SERVICE_PICKUP_ONLY;
    }

    public function isDropOnly(): bool
    {
        return $this->resolvedServiceType() === self::SERVICE_DROP_ONLY;
    }

    public function isShiftPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    public function needsPayment(): bool
    {
        return $this->driver_id !== null
            && $this->status !== 'cancelled'
            && $this->payment_status !== self::PAYMENT_PAID;
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'Paid',
            self::PAYMENT_PENDING => 'Awaiting confirmation',
            default => $this->driver_id ? 'Payment pending' : 'Unpaid',
        };
    }

    public function paymentStatusBadgeStyle(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'background:#d1fae5;color:#065f46;',
            self::PAYMENT_PENDING => 'background:#fef9c3;color:#92400e;',
            default => 'background:#fee2e2;color:#991b1b;',
        };
    }

    public const DRIVER_PAYOUT_UNPAID = 'unpaid';
    public const DRIVER_PAYOUT_PAID = 'paid';

    /**
     * @return array<string, mixed>
     */
    public function paymentApiArray(string $audience = 'user'): array
    {
        $this->loadMissing('latestInvoice');
        $settings = PaymentSetting::current();
        $invoice = $this->latestInvoice;
        $required = $this->needsPayment();
        $months = (int) ($this->duration_months ?: 1);

        $bill = $this->billApiArray();
        $unpaidBill = $audience !== 'driver'
            && $this->status !== 'cancelled'
            && $this->payment_status !== self::PAYMENT_PAID
            && (float) ($bill['amount'] ?? 0) > 0;
        if ($unpaidBill) {
            $required = true;
        }

        $payload = [
            'model' => 'monthly_advance',
            'required' => $required,
            'status' => $this->payment_status ?: self::PAYMENT_UNPAID,
            'status_label' => $this->paymentStatusLabel(),
            'payment_pending' => $required,
            'can_start_trip' => $this->isShiftPaid(),
            'message' => $required
                ? 'Payment is pending. The shift will start only after payment is completed.'
                : ($this->isShiftPaid() ? 'Payment received. Shift can start.' : null),
            'duration_months' => $months,
            'min_months' => 1,
            'shift_start_date' => $this->shift_start_date?->toDateString(),
            'shift_end_date' => $this->shift_end_date?->toDateString(),
            'distance_km' => $this->distance_km,
            'trip_count' => $this->trip_count,
            'amount' => $bill['amount'],
            'formatted_amount' => $bill['formatted_amount'],
            'bill' => $bill,
            'invoice' => $invoice?->toApiArray(),
            'methods' => ($audience === 'user' && $required) ? [
                'stripe_enabled' => false,
                'bank' => $settings->bankDetails(),
            ] : null,
            'next_step' => $required
                ? ($this->payment_status === self::PAYMENT_PENDING ? 'await_payment_confirmation' : 'pay_invoice')
                : null,
        ];

        if ($audience === 'driver') {
            $payload['methods'] = null;
            $payload['invoice'] = $invoice ? [
                'id' => $invoice->id,
                'status' => $invoice->status,
                'formatted_total' => $invoice->formattedTotal(),
            ] : null;
            $payload['driver_payout'] = $this->driverPayoutApiArray();
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function driverPayoutApiArray(): array
    {
        return [
            'paid_by' => 'company',
            'schedule' => 'month_end',
            'monthly_rate' => $this->driver_monthly_rate,
            'months' => (int) ($this->duration_months ?: 1),
            'total' => $this->driver_payout_amount,
            'due_on' => $this->driver_payout_due_on?->toDateString(),
            'status' => $this->driver_payout_status ?: self::DRIVER_PAYOUT_UNPAID,
            'paid_at' => $this->driver_payout_paid_at?->toIso8601String(),
        ];
    }

    public function requesterName(): string
    {
        $this->loadMissing('parent');

        return $this->parent?->name ?? 'Unknown';
    }

    public function typeLabel(): string
    {
        return strcasecmp((string) $this->type, 'self') === 0 ? 'Self' : 'Parent';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'accepted' => 'Accepted',
            'picked_up' => 'Picked Up',
            'dropped' => 'Dropped',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function trackingApiArray(): array
    {
        $this->loadMissing(['driver.driverVerification', 'vehicle']);
        $driver = $this->driver;
        $verification = $driver?->driverVerification;

        return [
            'status' => $this->status,
            'driver_id' => $this->driver_id,
            'vehicle_id' => $this->vehicle_id,
            'driver_status' => $driver?->last_ride_status,
            'driver_name' => $driver?->name,
            'driver_phone' => $driver?->phone,
            'driver_photo' => $verification?->documentUrl($verification->selfie_photo),
            'vehicle_plate' => $this->vehicle?->license_plate,
            'vehicle_name' => $this->vehicle?->name,
            'lat' => $driver?->last_lat !== null ? (float) $driver->last_lat : null,
            'lng' => $driver?->last_lng !== null ? (float) $driver->last_lng : null,
            'updated_at' => $driver?->last_location_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function todayRunApiArray(bool $includeOtp = false): ?array
    {
        return $this->todayRun()?->toApiArray($includeOtp);
    }

    /**
     * Today's day run (null until someone opens the shift today).
     */
    public function todayRun(): ?ShiftDayRun
    {
        $today = now()->toDateString();

        if ($this->relationLoaded('dayRuns')) {
            return $this->dayRuns->first(fn (ShiftDayRun $run) => $run->date?->toDateString() === $today);
        }

        return ShiftDayRun::query()
            ->where('pickup_request_id', $this->id)
            ->whereDate('date', $today)
            ->first();
    }

    /**
     * Booking status for the app. picked_up / dropped only count for today's run,
     * so a monthly shift never shows yesterday's progress.
     */
    public function effectiveStatus(?ShiftDayRun $run = null): string
    {
        if (! in_array($this->status, ['picked_up', 'dropped'], true)) {
            return (string) $this->status;
        }

        $run ??= $this->todayRun();

        return match ($run?->status) {
            ShiftDayRun::PICKED_UP => 'picked_up',
            ShiftDayRun::DROPPED, ShiftDayRun::COMPLETED => 'dropped',
            default => 'accepted',
        };
    }

    /**
     * Does this shift run today (active, inside its dates, on one of its days, not a holiday / skip)?
     */
    public function isScheduledToday(): bool
    {
        if (! in_array($this->status, ['accepted', 'picked_up', 'dropped'], true)) {
            return false;
        }

        $today = now()->startOfDay();
        if ($this->shift_start_date && $this->shift_start_date->gt($today)) {
            return false;
        }
        if ($this->shift_end_date && $this->shift_end_date->lt($today)) {
            return false;
        }

        $weekday = strtolower(now()->englishDayOfWeek);
        $days = collect($this->days ?? [])->map(fn ($day) => strtolower((string) $day));
        if (! $days->contains($weekday) && ! $days->contains(substr($weekday, 0, 3))) {
            return false;
        }

        return ! app(\App\Services\AttendanceService::class)->isOffDay($this);
    }

    /**
     * Today's progress: scheduled, started, arrived, picked_up, dropped, completed, skipped, absent or not_scheduled.
     */
    public function todayStatus(?ShiftDayRun $run = null): string
    {
        $run ??= $this->todayRun();

        if ((! $run || $run->status === ShiftDayRun::SCHEDULED) && ! $this->isScheduledToday()) {
            return 'not_scheduled';
        }

        return $run?->status ?? ShiftDayRun::SCHEDULED;
    }

    public function dayRuns()
    {
        return $this->hasMany(ShiftDayRun::class);
    }

    public function statusBadgeStyle(): string
    {
        return match ($this->status) {
            'pending' => 'background:#fef9c3;color:#92400e;',
            'accepted' => 'background:#dbeafe;color:#1e40af;',
            'picked_up' => 'background:#e0f2fe;color:#075985;',
            'dropped' => 'background:#eef4ff;color:#3f6fd9;',
            'completed' => 'background:#d1fae5;color:#065f46;',
            'cancelled' => 'background:#fee2e2;color:#991b1b;',
            default => 'background:#f3f4f6;color:#374151;',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'pending' => 'Pending',
            'accepted' => 'Accepted',
            'picked_up' => 'Picked Up',
            'dropped' => 'Dropped',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }

    private function formatTime(mixed $value): ?string
    {
        if (!$value) {
            return null;
        }

        return substr((string) $value, 0, 5);
    }

    /**
     * Distance fare the parent should see on the request card, even before a driver accepts.
     *
     * @return array<string, mixed>
     */
    public function billApiArray(): array
    {
        $this->loadMissing('latestInvoice');
        $invoice = $this->latestInvoice;
        if ($invoice && $invoice->status === Invoice::STATUS_CANCELLED) {
            $invoice = null;
        }

        $charge = self::activeFareCharge();
        $currency = strtoupper((string) ($invoice?->currency ?: $charge?->currency ?: 'PKR'));
        $distance = $this->distance_km !== null ? round((float) $this->distance_km, 2) : null;
        $trips = $this->trip_count !== null ? (int) $this->trip_count : null;
        $subtotal = $invoice
            ? round((float) $invoice->subtotal, 2)
            : ($this->estimated_amount !== null ? round((float) $this->estimated_amount, 2) : null);
        $tax = $invoice ? round((float) $invoice->tax_amount, 2) : 0.0;
        $amount = $invoice
            ? round((float) $invoice->total, 2)
            : $subtotal;
        $perTrip = ($subtotal !== null && $trips > 0) ? round($subtotal / $trips, 2) : null;
        $rate = $charge && (float) $charge->per_km_rate > 0
            ? round((float) $charge->per_km_rate, 2)
            : null;
        if ($rate === null && $perTrip !== null && $distance > 0) {
            $rate = round($perTrip / $distance, 2);
        }

        $money = fn (float $value): string => $currency . ' ' . number_format($value, 2);
        $formatted = $amount !== null ? ($invoice ? $invoice->formattedTotal() : $money($amount)) : null;

        $summary = null;
        if ($formatted && $distance !== null && $rate !== null && $trips && $subtotal !== null) {
            $summary = sprintf(
                '%s km × %s %s × %d trips = %s',
                number_format($distance, 2),
                $currency,
                number_format((float) $rate, 2),
                $trips,
                $money($subtotal)
            );
            if ($tax > 0) {
                $summary .= sprintf(' + tax %s = %s', $money($tax), $formatted);
            }
        }

        return [
            'distance_km' => $distance,
            'per_km_rate' => $rate,
            'per_trip_amount' => $perTrip,
            'trip_count' => $trips,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'amount' => $amount,
            'currency' => $currency,
            'formatted_amount' => $formatted,
            'summary' => $summary,
            'invoice_id' => $invoice?->id,
            'invoice_number' => $invoice?->invoice_number,
        ];
    }

    private static ?PickDropCharge $activeFareChargeCache = null;

    private static bool $activeFareChargeLoaded = false;

    private static function activeFareCharge(): ?PickDropCharge
    {
        if (! self::$activeFareChargeLoaded) {
            self::$activeFareChargeCache = PickDropCharge::query()->where('is_active', true)->first()
                ?: PickDropCharge::query()->first();
            self::$activeFareChargeLoaded = true;
        }

        return self::$activeFareChargeCache;
    }

    /**
     * Compact related-model payloads: only what the apps display, never KYC/bank/OTP columns.
     *
     * @return array<string, mixed>|null
     */
    private static function slimUser(?Model $user): ?array
    {
        return $user ? [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'avatar' => $user->avatar,
        ] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function slimStudent(?Model $student): ?array
    {
        return $student ? $student->only([
            'id', 'name', 'grade', 'school_name', 'school_location',
            'emergency_name', 'emergency_phone', 'emergency_relation',
        ]) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function slimVehicle(?Model $vehicle): ?array
    {
        return $vehicle ? $vehicle->only(['id', 'name', 'license_plate']) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function slimPlace(?Model $place): ?array
    {
        return $place ? $place->only(['id', 'name', 'latitude', 'longitude']) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(string $audience = 'user'): array
    {
        $this->loadMissing(['city', 'area', 'dropArea', 'student', 'driver', 'vehicle', 'stops.area']);
        $todayRun = $this->todayRun();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'service_type' => $this->resolvedServiceType(),
            'trip_mode' => $this->tripMode(),
            'trip_mode_label' => $this->tripModeLabel(),
            'status' => $this->effectiveStatus($todayRun),
            'today_status' => $this->todayStatus($todayRun),
            'is_scheduled_today' => $this->isScheduledToday(),
            'parent_id' => $this->parent_id,
            'parent' => $this->relationLoaded('parent') ? self::slimUser($this->parent) : null,
            'student_id' => $this->student_id,
            'student' => self::slimStudent($this->student),
            'driver_id' => $this->driver_id,
            'driver' => self::slimUser($this->driver),
            'vehicle_id' => $this->vehicle_id,
            'vehicle' => self::slimVehicle($this->vehicle),
            'city_id' => $this->city_id,
            'city' => self::slimPlace($this->city),
            'area_id' => $this->area_id,
            'area' => self::slimPlace($this->area),
            'drop_area_id' => $this->drop_area_id,
            'drop_area' => self::slimPlace($this->dropArea),
            'pickup_point' => $this->pickup_point,
            'pickup_lat' => $this->pickup_lat,
            'pickup_lng' => $this->pickup_lng,
            'drop_point' => $this->drop_point,
            'drop_lat' => $this->drop_lat,
            'drop_lng' => $this->drop_lng,
            'pickup_time' => $this->formatTime($this->pickup_time),
            'drop_time' => $this->formatTime($this->drop_time),
            'pickup' => [
                'point' => $this->pickup_point,
                'lat' => $this->pickup_lat,
                'lng' => $this->pickup_lng,
                'time' => $this->formatTime($this->pickup_time),
                'area_id' => $this->area_id,
                'area' => self::slimPlace($this->area),
            ],
            'drop' => [
                'point' => $this->drop_point,
                'lat' => $this->drop_lat,
                'lng' => $this->drop_lng,
                'time' => $this->formatTime($this->drop_time),
                'area_id' => $this->drop_area_id,
                'area' => self::slimPlace($this->dropArea),
            ],
            'stops' => $this->stops->map(fn (PickupRequestStop $stop) => $stop->toApiArray())->values()->all(),
            'journey' => $this->journeyApiArray(),
            'round_trip' => $this->round_trip !== false,
            'days' => $this->days ?? [],
            'duration_months' => (int) ($this->duration_months ?: 1),
            'shift_start_date' => $this->shift_start_date?->toDateString(),
            'shift_end_date' => $this->shift_end_date?->toDateString(),
            'distance_km' => $this->distance_km,
            'trip_count' => $this->trip_count,
            'estimated_amount' => $this->estimated_amount,
            'bill' => $this->billApiArray(),
            'payment_status' => $this->payment_status ?: self::PAYMENT_UNPAID,
            'payment' => $this->paymentApiArray($audience),
            'tracking' => $this->trackingApiArray(),
            'today' => $todayRun?->toApiArray($audience === 'user'),
            'passenger_count' => (int) ($this->passenger_count ?: 1),
            'auto_renew' => (bool) $this->auto_renew,
            'renewal_status' => $this->renewal_status ?: 'none',
            'match_expires_at' => $this->match_expires_at?->toIso8601String(),
            'assignment_source' => $this->assignment_source,
            'scheduled_date' => $this->scheduled_date?->toDateString(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->cancelled_by,
            'cancelled_by_role' => $this->cancelled_by_role,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

