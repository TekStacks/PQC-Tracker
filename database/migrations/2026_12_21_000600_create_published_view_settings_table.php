<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table that holds the published view settings: the item fields the view shows.
     */
    public function up(): void
    {
        Schema::create('published_view_settings', function (Blueprint $table) {
            $table->id();
            $table->json('visible_fields');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_view_settings');
    }
};
