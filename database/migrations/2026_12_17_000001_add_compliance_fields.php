<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->string('business_name', 150)->nullable();
            $table->string('registration_number', 80)->nullable();
        });

        // When the person agreed to the Terms and Privacy Policy (consent record).
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable();
        });

        // A parent confirms they are the child's parent/guardian and consents to the child's data being processed.
        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('guardian_consent_at')->nullable();
        });

        Schema::create('data_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('details')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_deletion_requests');
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn('guardian_consent_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('terms_accepted_at'));
        Schema::table('platform_settings', fn (Blueprint $t) => $t->dropColumn(['business_name', 'registration_number']));
    }
};
