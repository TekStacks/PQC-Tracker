<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_provider', 20)->nullable();
            $table->string('external_id')->nullable();
            $table->string('identity_issuer')->nullable();
            $table->string('identity_email')->nullable();
            $table->string('role')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('last_signed_in_at')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->string('password')->nullable()->change();

            $table->unique(['identity_provider', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['identity_provider', 'external_id']);
            $table->dropColumn([
                'identity_provider', 'external_id', 'identity_issuer', 'identity_email', 'role', 'active', 'last_signed_in_at', 'must_change_password',
            ]);
            $table->string('password')->nullable(false)->change();
        });
    }
};
