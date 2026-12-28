<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the record of each month's digest run: the month it covers, when it started and finished, who it went to
     * and who it failed for. One run per month.
     */
    public function up(): void
    {
        Schema::create('digest_runs', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7)->unique();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->json('recipients');
            $table->json('failures');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digest_runs');
    }
};
