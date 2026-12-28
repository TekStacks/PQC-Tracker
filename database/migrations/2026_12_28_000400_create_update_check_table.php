<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table that holds the update check: whether it runs and the latest version the site last gave.
     */
    public function up(): void
    {
        Schema::create('update_check', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true);
            $table->string('latest_version', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_check');
    }
};
