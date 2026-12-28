<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('vehicle_categories')
            ->where(function ($query) {
                $query->whereNull('vehicle_type')->orWhere('vehicle_type', '');
            })
            ->get(['id', 'vehicle_name']);

        foreach ($rows as $row) {
            $name = trim((string) $row->vehicle_name);
            if ($name === '') {
                continue;
            }

            $type = $name;
            if (preg_match('/^\d+\s*-?\s*seater\s+(.+)$/i', $name, $matches) === 1) {
                $type = trim($matches[1]);
            }

            DB::table('vehicle_categories')->where('id', $row->id)->update([
                'vehicle_type' => mb_substr($type, 0, 50),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Existing category names and vehicle links stay in place.
    }
};
