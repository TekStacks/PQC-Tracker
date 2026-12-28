<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the items: the workbook's columns in its order, then the tracking fields. A host and port is unique among
     * items that are not retired.
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('system_name')->nullable();
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->default(443);
            $table->string('owner')->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained();
            $table->boolean('vendor_run')->nullable();
            $table->string('protects')->nullable();
            $table->string('tls_version')->nullable();
            $table->string('cipher_suite')->nullable();
            $table->string('kex_group')->nullable();
            $table->string('pq_hybrid')->nullable();
            $table->string('cert_key_type')->nullable();
            $table->unsignedInteger('cert_key_bits')->nullable();
            $table->string('cert_sig_alg')->nullable();
            $table->string('cert_issuer')->nullable();
            $table->string('cert_subject')->nullable();
            $table->text('cert_sans')->nullable();
            $table->date('cert_expires_on')->nullable();
            $table->string('chain_trusted')->nullable();
            $table->unsignedInteger('secrecy_years')->nullable();
            $table->string('who_can_change')->nullable();
            $table->string('priority')->default('unset');
            $table->text('notes')->nullable();
            $table->date('last_scan_on')->nullable();
            $table->string('scan_tool')->nullable();
            $table->text('scan_error')->nullable();
            $table->string('remediation_status')->default('not_started');
            $table->date('target_date')->nullable();
            $table->text('remediation_notes')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->date('first_seen_on');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX items_active_host_port_unique ON items (host, port) WHERE retired_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
