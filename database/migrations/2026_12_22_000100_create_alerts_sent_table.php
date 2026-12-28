<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the record of each alert sent: its subject, type, threshold, the date it was due for and the day it went.
     */
    public function up(): void
    {
        Schema::create('alerts_sent', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('type');
            $table->string('threshold');
            $table->date('due_on');
            $table->date('sent_on');
            $table->timestamp('created_at')->nullable();
            $table->unique(['subject_type', 'subject_id', 'type', 'threshold', 'due_on', 'sent_on'], 'alerts_sent_claim_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts_sent');
    }
};
