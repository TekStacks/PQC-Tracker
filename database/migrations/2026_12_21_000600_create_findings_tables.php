<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the batches a scan token posts and the findings each batch queues for review. A batch id is unique per
     * token.
     */
    public function up(): void
    {
        Schema::create('finding_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_token_id')->constrained();
            $table->string('batch_key', 100);
            $table->json('receipt');
            $table->timestamps();

            $table->unique(['scan_token_id', 'batch_key']);
        });

        Schema::create('findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finding_batch_id')->constrained();
            $table->unsignedInteger('row');
            $table->string('host');
            $table->unsignedInteger('port');
            $table->string('match');
            $table->string('status')->default('pending');
            $table->foreignId('item_id')->nullable()->constrained();
            $table->foreignId('retired_item_id')->nullable()->constrained('items');
            $table->json('raw');
            $table->json('values');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['host', 'port', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('findings');
        Schema::dropIfExists('finding_batches');
    }
};
