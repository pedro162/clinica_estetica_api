<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('work_order_requests', function (Blueprint $table) {
            $table->string('user_id')
                ->nullable()
                ->after('tenant_id');

            $table->string('idempotency_key', 100)
                ->nullable()
                ->after('request_id');

            $table->string('payload_hash', 64)
                ->nullable()
                ->after('payload');

            $table->timestamp('rejected_at')
                ->nullable()
                ->after('completed_at');

            $table->unique(
                ['tenant_id', 'idempotency_key'],
                'work_order_requests_idempotency_unique'
            );

            $table->index(
                ['status', 'created_at'],
                'work_order_requests_status_created_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_order_requests', function (Blueprint $table) {
            $table->dropUnique(
                'work_order_requests_idempotency_unique'
            );

            $table->dropIndex(
                'work_order_requests_status_created_index'
            );

            $table->dropColumn([
                'user_id',
                'idempotency_key',
                'payload_hash',
                'rejected_at',
            ]);
        });
    }
};
