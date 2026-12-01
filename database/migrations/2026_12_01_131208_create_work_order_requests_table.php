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
        Schema::create('work_order_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id');
            $table->uuid('correlation_id');
            $table->string('tenant_id');
            $table->string('status')->default('PENDING');
            $table->string('external_code')->nullable();
            $table->string('work_order_id')->nullable();
            $table->json('payload');
            $table->json('error')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unique(['tenant_id', 'request_id']);
            $table->unique('correlation_id');
            $table->index(['tenant_id', 'status']);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_order_requests');
    }
};
