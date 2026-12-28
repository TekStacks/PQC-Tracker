<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the item a reviewer linked a New finding to, which takes the scanned host and port on accept.
     */
    public function up(): void
    {
        Schema::table('findings', function (Blueprint $table) {
            $table->foreignId('linked_item_id')->nullable()->after('retired_item_id')->constrained('items');
        });
    }

    public function down(): void
    {
        Schema::table('findings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('linked_item_id');
        });
    }
};
