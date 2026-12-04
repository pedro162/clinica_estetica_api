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
            $table->string('remote_tenant_id')
                ->nullable()
                ->after('tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_order_requests', function (Blueprint $table) {
            $table->dropColumn('remote_tenant_id');
        });
    }
};
