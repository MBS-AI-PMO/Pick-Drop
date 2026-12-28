<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issue_categories', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        $now = now();
        $titles = [
            'Driver is late',
            'Driver did not arrive',
            'Wrong pickup or drop location',
            'Vehicle problem',
            'Driver behavior',
            'Safety concern',
            'Payment problem',
            'Other',
        ];

        DB::table('issue_categories')->insert(array_map(
            fn (string $title, int $index) => [
                'title' => $title,
                'sort_order' => $index + 1,
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $titles,
            array_keys($titles)
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_categories');
    }
};
