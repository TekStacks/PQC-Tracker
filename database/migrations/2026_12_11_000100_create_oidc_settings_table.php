<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the one row of OIDC sign-in settings.
     */
    public function up(): void
    {
        Schema::create('oidc_settings', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 60)->nullable();
            $table->string('issuer_url');
            $table->string('client_id');
            $table->text('client_secret');
            $table->json('allowed_domains')->nullable();
            $table->string('default_role')->nullable();
            $table->timestamp('tested_at')->nullable();
            $table->boolean('only_way_in')->default(false);
            $table->boolean('debug')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oidc_settings');
    }
};
