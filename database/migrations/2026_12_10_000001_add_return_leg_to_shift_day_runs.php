<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shift_day_runs')) {
            return;
        }

        Schema::table('shift_day_runs', function (Blueprint $table) {
            if (! Schema::hasColumn('shift_day_runs', 'return_picked_at')) {
                $table->timestamp('return_picked_at')->nullable();
            }
            if (! Schema::hasColumn('shift_day_runs', 'return_dropped_at')) {
                $table->timestamp('return_dropped_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('shift_day_runs')) {
            return;
        }

        Schema::table('shift_day_runs', function (Blueprint $table) {
            foreach (['return_picked_at', 'return_dropped_at'] as $column) {
                if (Schema::hasColumn('shift_day_runs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
