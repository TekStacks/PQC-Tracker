<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the logo slots: where each uploaded logo is kept on the private disk, by slot.
     */
    public function up(): void
    {
        Schema::table('branding_settings', function (Blueprint $table) {
            $table->json('logos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branding_settings', function (Blueprint $table) {
            $table->dropColumn('logos');
        });
    }
};
