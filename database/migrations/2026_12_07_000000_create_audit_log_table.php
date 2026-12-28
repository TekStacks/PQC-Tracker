<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the append only audit log; triggers refuse any UPDATE or DELETE on it.
     */
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at');
            $table->string('event');
            $table->text('sentence');
            $table->nullableMorphs('subject');
            $table->string('actor_kind');
            $table->foreignId('causer_id')->nullable()->index();
            $table->string('causer_name')->nullable();
            $table->string('channel');
            $table->string('process_name')->nullable();
            $table->string('api_token_id')->nullable();
            $table->string('api_token_name')->nullable();
            $table->json('old')->nullable();
            $table->json('attributes')->nullable();
            $table->boolean('raw')->default(false);
            $table->string('request_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
        });

        DB::unprepared("CREATE TRIGGER audit_log_no_update BEFORE UPDATE ON audit_log BEGIN SELECT RAISE(ABORT, 'The audit log is append only.'); END");
        DB::unprepared("CREATE TRIGGER audit_log_no_delete BEFORE DELETE ON audit_log BEGIN SELECT RAISE(ABORT, 'The audit log is append only.'); END");
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
