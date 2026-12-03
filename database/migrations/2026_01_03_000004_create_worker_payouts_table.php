<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_job_id')->unique()->constrained('service_jobs')->cascadeOnDelete();
            $table->string('momo_provider', 32)->nullable();
            $table->string('momo_number', 20)->nullable();
            $table->string('momo_account_name', 120)->nullable();
            $table->decimal('amount_ghs', 10, 2);
            $table->string('status', 24)->default('pending_payout')->index();
            $table->string('payout_reference', 64)->nullable()->unique();
            $table->timestamp('paid_out_at')->nullable();
            $table->timestamps();

            $table->index(['artisan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_payouts');
    }
};
