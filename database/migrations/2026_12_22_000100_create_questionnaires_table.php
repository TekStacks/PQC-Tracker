<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the questionnaire rounds, one record per vendor per round.
     */
    public function up(): void
    {
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained();
            $table->string('round_label');
            $table->string('status')->default('not_sent');
            $table->date('sent_on')->nullable();
            $table->date('due_on')->nullable();
            $table->date('received_on')->nullable();
            $table->date('follow_up_on')->nullable();
            $table->date('pqc_roadmap_on')->nullable();
            $table->boolean('hybrid_ml_kem')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questionnaires');
    }
};
