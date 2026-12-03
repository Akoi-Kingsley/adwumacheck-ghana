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
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->string('before_photo_path')->nullable()->after('handover_otp');
            $table->string('after_photo_path')->nullable()->after('before_photo_path');
            $table->timestamp('disputed_at')->nullable()->after('completed_at');
            $table->text('dispute_reason')->nullable()->after('disputed_at');
            $table->timestamp('cancelled_at')->nullable()->after('dispute_reason');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropColumn([
                'before_photo_path',
                'after_photo_path',
                'disputed_at',
                'dispute_reason',
                'cancelled_at',
                'cancellation_reason',
            ]);
        });
    }
};
