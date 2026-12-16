<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->string('portal_name', 100)->nullable();
            $table->string('portal_tagline', 160)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('support_email')->nullable();
            $table->string('support_phone', 40)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('footer_text', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropColumn([
                'portal_name', 'portal_tagline', 'logo_path', 'favicon_path',
                'support_email', 'support_phone', 'address', 'footer_text',
            ]);
        });
    }
};
