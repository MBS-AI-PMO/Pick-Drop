<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('vehicle_categories')
            ->whereNotNull('vehicle_type')
            ->where('vehicle_type', '!=', '')
            ->where('passenger_capacity', '>', 0)
            ->get(['id', 'vehicle_name', 'vehicle_type', 'passenger_capacity']);

        foreach ($rows as $row) {
            $name = trim((string) $row->vehicle_name);
            $type = trim((string) $row->vehicle_type);

            if ($name === '' || strcasecmp($name, $type) !== 0) {
                continue;
            }

            if (preg_match('/\d+\s*-?\s*seater/i', $name) === 1) {
                continue;
            }

            DB::table('vehicle_categories')->where('id', $row->id)->update([
                'vehicle_name' => $row->passenger_capacity.'-Seater '.$type,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Category ids and vehicle links stay in place.
    }
};
