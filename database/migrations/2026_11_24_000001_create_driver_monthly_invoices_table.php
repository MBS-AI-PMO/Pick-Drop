<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('driver_monthly_invoices')) {
            return;
        }

        Schema::create('driver_monthly_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->char('month', 7);
            $table->string('driver_name');
            $table->string('driver_phone')->nullable();
            $table->string('driver_email')->nullable();
            $table->unsignedInteger('total_trips')->default(0);
            $table->decimal('total_km', 12, 2)->default(0);
            $table->decimal('per_km_rate', 10, 2)->default(0);
            $table->decimal('total_payment', 12, 2)->default(0);
            $table->string('status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['driver_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_monthly_invoices');
    }
};
