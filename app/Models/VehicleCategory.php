<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_name',
        'vehicle_type',
        'passenger_capacity',
        'status',
    ];

    protected $appends = [
        'display_name',
    ];

    public function getDisplayNameAttribute(): string
    {
        $name = trim((string) $this->vehicle_name);
        $type = trim((string) $this->vehicle_type);
        $seats = (int) $this->passenger_capacity;

        if ($name !== '' && preg_match('/\d+\s*-?\s*seater/i', $name) === 1) {
            return $name;
        }

        if ($type !== '' && $seats > 0) {
            return $seats.'-Seater '.$type;
        }

        if ($name !== '' && $seats > 0) {
            return $seats.'-Seater '.$name;
        }

        return $name !== '' ? $name : '—';
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'category_id');
    }
}
