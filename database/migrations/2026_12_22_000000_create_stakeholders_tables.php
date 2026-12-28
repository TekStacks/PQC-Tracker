<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the stakeholders and their assignments to items and vendors.
     */
    public function up(): void
    {
        Schema::create('stakeholders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('title')->nullable();
            $table->boolean('digest_enabled')->default(true);
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('item_stakeholder', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['item_id', 'stakeholder_id']);
            $table->index('stakeholder_id');
        });

        Schema::create('vendor_stakeholder', function (Blueprint $table) {
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stakeholder_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['vendor_id', 'stakeholder_id']);
            $table->index('stakeholder_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_stakeholder');
        Schema::dropIfExists('item_stakeholder');
        Schema::dropIfExists('stakeholders');
    }
};
