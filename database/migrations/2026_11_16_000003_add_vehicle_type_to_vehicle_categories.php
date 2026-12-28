<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('vehicle_categories', 'vehicle_type')) {
                $table->string('vehicle_type', 50)->nullable()->after('vehicle_name');
            }
        });

        $catalog = [
            ['Car', 2, '2-Seater Car'],
            ['Car', 4, '4-Seater Car'],
            ['Car', 5, '5-Seater Car'],
            ['Car', 7, '7-Seater Car'],
            ['Van', 8, '8-Seater Van'],
            ['Van', 10, '10-Seater Van'],
            ['Van', 12, '12-Seater Van'],
            ['Van', 15, '15-Seater Van'],
            ['Bus', 20, '20-Seater Bus'],
            ['Bus', 30, '30-Seater Bus'],
            ['Bus', 40, '40-Seater Bus'],
            ['Bus', 50, '50-Seater Bus'],
            ['Bus', 60, '60-Seater Bus'],
            ['Coaster', 22, '22-Seater Coaster'],
            ['Minibus', 14, '14-Seater Minibus'],
            ['Hiace', 15, '15-Seater Hiace'],
            ['Pickup', 2, '2-Seater Pickup'],
            ['Truck', 3, '3-Seater Truck'],
        ];

        $now = now();

        foreach ($catalog as [$type, $seats, $name]) {
            $existing = DB::table('vehicle_categories')->where('vehicle_name', $name)->first();
            if ($existing) {
                if ($existing->vehicle_type === null || $existing->vehicle_type === '') {
                    DB::table('vehicle_categories')->where('id', $existing->id)->update([
                        'vehicle_type' => $type,
                        'updated_at' => $now,
                    ]);
                }
                continue;
            }

            DB::table('vehicle_categories')->insert([
                'vehicle_name' => $name,
                'vehicle_type' => $type,
                'passenger_capacity' => $seats,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('vehicle_categories', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_categories', 'vehicle_type')) {
                $table->dropColumn('vehicle_type');
            }
        });
    }
};
