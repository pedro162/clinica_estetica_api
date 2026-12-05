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
        Schema::table('integration_inboxes', function (Blueprint $table) {
            $table->string('producer', 100)
                ->nullable()
                ->after('event_id');

            $table->string('tenant_id')
                ->nullable()
                ->after('producer');

            $table->string('payload_hash', 64)
                ->nullable()
                ->after('correlation_id');

            $table->index(
                'correlation_id',
                'integration_inboxes_correlation_index'
            );

            $table->index(
                ['producer', 'event_type'],
                'integration_inboxes_producer_type_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('integration_inboxes', function (Blueprint $table) {
            $table->dropIndex(
                'integration_inboxes_correlation_index'
            );

            $table->dropIndex(
                'integration_inboxes_producer_type_index'
            );

            $table->dropColumn([
                'producer',
                'tenant_id',
                'payload_hash',
            ]);
        });
    }
};
