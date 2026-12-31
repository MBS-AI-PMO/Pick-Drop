<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'avatar',
        'terms_accepted_at',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'duty_status',
        'details',
        'city_id',
        'service_areas',
        'available_seats',
        'availability_hours',
        'otp',
        'phone_otp',
        'phone_otp_expires_at',
        'phone_verified_at',
        'referral_code',
        'email_verified_at',
        'admin_verified_at',
        'last_lat',
        'last_lng',
        'last_location_at',
        'last_ride_status',
        'emergency_contact_name',
        'emergency_contact_phone',
        'referred_by',
        'referral_balance',
        'bank_name',
        'bank_account_title',
        'bank_account_number',
        'bank_iban',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'phone_otp',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'admin_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'phone_otp_expires_at' => 'datetime',
            'last_location_at' => 'datetime',
            'last_lat' => 'float',
            'last_lng' => 'float',
            'password' => 'hashed',
            'details' => 'array',
            'service_areas' => 'array',
            'availability_hours' => 'array',
            'available_seats' => 'integer',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return strcasecmp(trim((string) $this->role), 'Super Admin') === 0;
    }

    public function isInactive(): bool
    {
        return strcasecmp(trim((string) $this->status), 'Inactive') === 0;
    }

    public function isPanelAdmin(): bool
    {
        $role = strtolower(trim((string) $this->role));

        return in_array($role, ['admin', 'super admin'], true);
    }

    public function isOnDuty(): bool
    {
        return strcasecmp(trim((string) ($this->duty_status ?: 'on_duty')), 'off_duty') !== 0;
    }

    public function canManageAdmins(): bool
    {
        return $this->isSuperAdmin();
    }

    public static function ensureSuperAdminExists(): void
    {
        if (static::whereRaw('LOWER(TRIM(role)) = ?', ['super admin'])->exists()) {
            return;
        }

        $firstAdmin = static::where('role', 'Admin')->orderBy('id')->first();

        if ($firstAdmin) {
            $firstAdmin->update(['role' => 'Super Admin']);
        }
    }

    public function contactPhone(): ?string
    {
        return $this->phone ?: (is_array($this->details) ? ($this->details['contact'] ?? null) : null);
    }

    /**
     * Address from the profile, or from the KYC form when the profile has none.
     */
    public function homeAddress(): ?string
    {
        $details = is_array($this->details) ? $this->details : [];
        $verification = $this->isParentSelf() ? $this->parentSelfVerification : $this->driverVerification;

        return ($details['address'] ?? null) ?: ($details['home_address'] ?? null) ?: $verification?->address;
    }

    public function vehicle()
    {
        return $this->hasOne(Vehicle::class, 'driver_id');
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'parent_id');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function assignedVehicle()
    {
        return $this->hasOne(Vehicle::class, 'driver_id');
    }

    public function driverPickupRequests()
    {
        return $this->hasMany(PickupRequest::class, 'driver_id');
    }

    public function driverPayrollBills()
    {
        return $this->hasMany(DriverPayrollBill::class, 'driver_id');
    }

    public function payrolls()
    {
        return $this->hasMany(DriverPayroll::class, 'driver_id');
    }

    /**
     * @return array<string, string|null>
     */
    public function paymentAccountDetails(): array
    {
        return [
            'bank_name' => $this->bank_name,
            'account_title' => $this->bank_account_title,
            'account_number' => $this->bank_account_number,
            'iban' => $this->bank_iban,
        ];
    }

    public function hasPaymentAccount(): bool
    {
        return filled($this->bank_account_number) || filled($this->bank_iban);
    }

    public function driverVerification()
    {
        return $this->hasOne(DriverVerification::class);
    }

    public function vehicleVerification()
    {
        return $this->hasOne(DriverVehicleVerification::class);
    }

    public function parentSelfVerification()
    {
        return $this->hasOne(ParentSelfVerification::class);
    }

    public function commuteProfile()
    {
        return $this->hasOne(SelfCommuteProfile::class);
    }

    public function needsPhoneVerification(): bool
    {
        return filled($this->phone) && is_null($this->phone_verified_at);
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function isParentAccount(): bool
    {
        return strcasecmp(trim((string) $this->role), 'parent') === 0;
    }

    public function isSelfAccount(): bool
    {
        return strcasecmp(trim((string) $this->role), 'self') === 0;
    }

    public function isParentSelf(): bool
    {
        return $this->isParentAccount() || $this->isSelfAccount();
    }

    public function parentSelfKycStatus(): string
    {
        $status = $this->parentSelfVerification?->status;

        if (! is_string($status) || trim($status) === '' || strcasecmp($status, 'null') === 0) {
            return $this->admin_verified_at ? 'approved' : 'not_submitted';
        }

        return strtolower(trim($status));
    }

    public function hasChildren(): bool
    {
        if ($this->relationLoaded('students')) {
            return $this->students->isNotEmpty();
        }

        return $this->students()->exists();
    }

    public function hasCommuteProfile(): bool
    {
        if ($this->relationLoaded('commuteProfile')) {
            return $this->commuteProfile !== null;
        }

        return $this->commuteProfile()->exists();
    }

    public function isParentSelfOnboardingComplete(): bool
    {
        if ($this->parentSelfKycStatus() !== 'approved') {
            return false;
        }

        if ($this->isSelfAccount()) {
            return $this->hasCommuteProfile();
        }

        if ($this->isParentAccount()) {
            return $this->hasChildren();
        }

        return false;
    }

    public function parentSelfNextStep(): string
    {
        if (is_null($this->email_verified_at)) {
            return 'verify_email';
        }

        if ($this->needsPhoneVerification()) {
            return 'verify_phone';
        }

        $kycStatus = $this->parentSelfKycStatus();
        if ($kycStatus !== 'approved') {
            return match ($kycStatus) {
                'pending' => 'kyc_pending',
                'rejected' => 'kyc_resubmit',
                default => 'kyc_submit',
            };
        }

        if ($this->isSelfAccount()) {
            if (!$this->hasCommuteProfile()) {
                return 'setup_locations';
            }

            return $this->hasPickupRequests() ? 'dashboard' : 'create_request';
        }

        if (!$this->hasChildren()) {
            return 'add_children';
        }

        return $this->hasPickupRequests() ? 'dashboard' : 'create_request';
    }

    public function pickupRequests()
    {
        return $this->hasMany(PickupRequest::class, 'parent_id');
    }

    public function hasPickupRequests(): bool
    {
        if ($this->relationLoaded('pickupRequests')) {
            return $this->pickupRequests
                ->whereNotIn('status', ['cancelled'])
                ->isNotEmpty();
        }

        return $this->pickupRequests()->whereNotIn('status', ['cancelled'])->exists();
    }

    /**
     * Profile picture URL from the verified KYC selfie (parent/self or driver).
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset("storage/".$this->avatar) : null;
    }

    public function profilePhotoUrl(): ?string
    {
        if ($this->isParentSelf()) {
            $this->loadMissing('parentSelfVerification');
            $verification = $this->parentSelfVerification;

            return $verification?->documentUrl($verification->selfie_photo);
        }

        $this->loadMissing('driverVerification');
        $verification = $this->driverVerification;

        return $verification?->documentUrl($verification->selfie_photo);
    }

    /**
     * Parent / Self API payload with onboarding status.
     *
     * @return array<string, mixed>
     */
    public function toParentSelfApiArray(): array
    {
        $this->loadMissing([
            'city',
            'parentSelfVerification.city',
            'commuteProfile.city',
            'commuteProfile.pickupArea',
            'commuteProfile.dropArea',
        ]);

        $details = is_array($this->details) ? $this->details : [];
        $base = $this->toArray();
        $base['address'] = $details['address'] ?? null;
        $base['contact'] = $this->phone ?? ($details['contact'] ?? null);
        $base['profile_photo'] = $this->profilePhotoUrl();
        $base['account_type'] = strtolower(trim((string) $this->role));
        $base['kyc_status'] = $this->parentSelfKycStatus();
        $base['next_step'] = $this->parentSelfNextStep();
        $base['onboarding_complete'] = $this->isParentSelfOnboardingComplete();
        $base['phone_verified'] = $this->phone_verified_at !== null;
        $base['needs_phone_verification'] = $this->needsPhoneVerification();
        $base['verification'] = $this->parentSelfVerification
            ? $this->parentSelfVerification->toApiArray()
            : null;
        $base['commute_profile'] = $this->isSelfAccount()
            ? $this->commuteProfile?->toApiArray()
            : null;
        $base['children_count'] = $this->isParentAccount()
            ? ($this->relationLoaded('students') ? $this->students->count() : $this->students()->count())
            : 0;

        return $base;
    }

    public function kycStatus(): string
    {
        if ($this->isParentSelf()) {
            return $this->parentSelfKycStatus();
        }

        $status = $this->driverVerification?->status;

        if (! is_string($status) || trim($status) === '' || strcasecmp($status, 'null') === 0) {
            return $this->admin_verified_at ? 'approved' : 'not_submitted';
        }

        return strtolower(trim($status));
    }

    /**
     * Admin-facing verification badge label for People → Users.
     */
    public function verificationBadgeLabel(): string
    {
        return match ($this->kycStatus()) {
            'approved' => 'Verified',
            'pending' => 'Pending',
            'rejected' => 'Rejected',
            default => 'Unverified',
        };
    }

    public function vehicleVerificationStatus(): string
    {
        return $this->vehicleVerification?->status ?? 'not_submitted';
    }

    public function hasServiceAreas(): bool
    {
        return count($this->service_areas ?? []) > 0;
    }

    public function vehicleSeatCapacity(): ?int
    {
        $this->loadMissing('assignedVehicle.category');
        $capacity = (int) ($this->assignedVehicle?->category?->passenger_capacity ?? 0);

        return $capacity > 0 ? $capacity : null;
    }

    public function effectiveAvailableSeats(): ?int
    {
        $vehicleCap = $this->vehicleSeatCapacity();
        $offered = $this->available_seats !== null ? (int) $this->available_seats : null;

        if ($offered === null && $vehicleCap === null) {
            return null;
        }
        if ($offered === null) {
            return $vehicleCap;
        }
        if ($vehicleCap === null) {
            return max(1, $offered);
        }

        return max(1, min($offered, $vehicleCap));
    }

    /**
     * @return list<array{day: string, start: string, end: string}>
     */
    public function normalizedAvailabilityHours(): array
    {
        $rows = [];
        foreach ($this->availability_hours ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $day = strtolower(trim((string) ($row['day'] ?? '')));
            $start = substr((string) ($row['start'] ?? ''), 0, 5);
            $end = substr((string) ($row['end'] ?? ''), 0, 5);
            if ($day === '' || ! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
                continue;
            }
            if ($start >= $end) {
                continue;
            }
            $rows[] = [
                'day' => $day,
                'start' => $start,
                'end' => $end,
            ];
        }

        return array_values($rows);
    }

    /**
     * @param  list<string>  $requestDays
     */
    public function isAvailableForShift(array $requestDays, ?string $pickupTime = null, ?string $dropTime = null): bool
    {
        $windows = $this->normalizedAvailabilityHours();
        if ($windows === []) {
            // No hours set yet = available any time (backward compatible).
            return true;
        }

        $dayMap = [
            'mon' => 'monday', 'monday' => 'monday',
            'tue' => 'tuesday', 'tuesday' => 'tuesday',
            'wed' => 'wednesday', 'wednesday' => 'wednesday',
            'thu' => 'thursday', 'thursday' => 'thursday',
            'fri' => 'friday', 'friday' => 'friday',
            'sat' => 'saturday', 'saturday' => 'saturday',
            'sun' => 'sunday', 'sunday' => 'sunday',
        ];

        $normalizedDays = collect($requestDays)
            ->map(fn ($d) => $dayMap[strtolower(trim((string) $d))] ?? strtolower(trim((string) $d)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($normalizedDays === []) {
            return true;
        }

        $pickup = $pickupTime ? substr($pickupTime, 0, 5) : null;
        $drop = $dropTime ? substr($dropTime, 0, 5) : null;

        foreach ($normalizedDays as $day) {
            $dayWindows = collect($windows)->where('day', $day)->values();
            if ($dayWindows->isEmpty()) {
                return false;
            }

            $timeFits = function (?string $time) use ($dayWindows): bool {
                if ($time === null || $time === '') {
                    return true;
                }

                return $dayWindows->contains(fn (array $w) => $time >= $w['start'] && $time <= $w['end']);
            };

            if (! $timeFits($pickup) || ! $timeFits($drop)) {
                return false;
            }
        }

        return true;
    }

    public function isOnboardingComplete(): bool
    {
        return strcasecmp($this->kycStatus(), 'approved') === 0;
    }

    public function driverCityId(): ?int
    {
        if ($this->city_id) {
            return (int) $this->city_id;
        }

        return $this->driverVerification?->city_id
            ? (int) $this->driverVerification->city_id
            : null;
    }

    public function driverNextStep(): string
    {
        if (strcasecmp($this->kycStatus(), 'approved') === 0) {
            return 'dashboard';
        }

        if (is_null($this->email_verified_at)) {
            return 'verify_email';
        }

        if ($this->needsPhoneVerification()) {
            return 'verify_phone';
        }

        return match ($this->kycStatus()) {
            'pending' => 'kyc_pending',
            'rejected' => 'kyc_resubmit',
            default => 'kyc_submit',
        };
    }

    /**
     * Driver API: city relation + service_areas as full area rows (ids stored on user).
     *
     * @return array<string, mixed>
     */
    public function toDriverApiArray(): array
    {
        $this->loadMissing(['city', 'assignedVehicle.category', 'driverVerification.city', 'vehicleVerification.category']);

        $areaIds = array_values(array_unique(array_map('intval', $this->service_areas ?? [])));

        /** @var Collection<int, Area> $byId */
        $byId = $areaIds === []
            ? new Collection
            : Area::whereIn('id', $areaIds)->get()->keyBy('id');

        $map = static function (array $idList) use ($byId): array {
            return collect($idList)
                ->map(fn (int $id) => $byId->get($id))
                ->filter()
                ->values()
                ->all();
        };

        $base = $this->toArray();
        $base['city'] = $this->city;
        $base['vehicle'] = $this->assignedVehicle;
        $base['service_areas'] = $map(array_map('intval', $this->service_areas ?? []));
        $base['available_seats'] = $this->available_seats;
        $base['vehicle_seat_capacity'] = $this->vehicleSeatCapacity();
        $base['effective_available_seats'] = $this->effectiveAvailableSeats();
        $base['availability_hours'] = $this->normalizedAvailabilityHours();
        $base['profile_photo'] = $this->profilePhotoUrl();
        $base['kyc_status'] = $this->kycStatus();
        $base['vehicle_verification_status'] = $this->vehicleVerificationStatus();
        $base['service_areas_setup'] = $this->hasServiceAreas();
        $base['onboarding_complete'] = $this->isOnboardingComplete();
        $base['duty_status'] = $this->duty_status ?: 'on_duty';
        $base['is_on_duty'] = $this->isOnDuty();
        $base['next_step'] = $this->driverNextStep();
        $base['phone_verified'] = $this->phone_verified_at !== null;
        $base['needs_phone_verification'] = $this->needsPhoneVerification();
        $base['last_lat'] = $this->last_lat;
        $base['last_lng'] = $this->last_lng;
        $base['last_location_at'] = $this->last_location_at?->toIso8601String();
        $base['verification'] = $this->driverVerification
            ? $this->driverVerification->toApiArray()
            : null;
        $base['vehicle_verification'] = $this->vehicleVerification
            ? $this->vehicleVerification->toApiArray()
            : null;
        $base['payment_account'] = $this->paymentAccountDetails();
        $base['has_payment_account'] = $this->hasPaymentAccount();

        return $base;
    }
}
