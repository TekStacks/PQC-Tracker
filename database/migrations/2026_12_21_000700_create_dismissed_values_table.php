<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of scanned values a reviewer dismissed or left unticked, one per host, port and field.
     */
    public function up(): void
    {
        Schema::create('dismissed_values', function (Blueprint $table) {
            $table->id();
            $table->string('host');
            $table->unsignedInteger('port');
            $table->string('field', 50);
            $table->json('value');
            $table->timestamps();

            $table->unique(['host', 'port', 'field']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dismissed_values');
    }
};
