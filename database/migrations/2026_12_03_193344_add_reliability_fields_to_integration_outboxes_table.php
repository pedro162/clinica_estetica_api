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
        Schema::table('integration_outboxes', function (Blueprint $table) {
            $table->uuid('lock_token')
                ->nullable()
                ->after('claimed_at');

            $table->timestamp('locked_until')
                ->nullable()
                ->after('lock_token');

            $table->timestamp('next_attempt_at')
                ->nullable()
                ->after('locked_until');

            $table->text('last_error')
                ->nullable()
                ->after('attempts');

            $table->index(
                ['status', 'next_attempt_at', 'locked_until'],
                'integration_outboxes_available_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('integration_outboxes', function (Blueprint $table) {
            $table->dropIndex(
                'integration_outboxes_available_index'
            );

            $table->dropColumn([
                'lock_token',
                'locked_until',
                'next_attempt_at',
                'last_error',
            ]);
        });
    }
};
