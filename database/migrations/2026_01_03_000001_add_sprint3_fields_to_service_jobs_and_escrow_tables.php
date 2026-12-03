<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->string('promo_code', 40)->nullable()->after('platform_fee_ghs');
            $table->decimal('fee_discount_ghs', 10, 2)->default(0.00)->after('promo_code');
            $table->boolean('is_third_party_booking')->default(false)->after('area');
            $table->string('onsite_contact_name', 120)->nullable()->after('is_third_party_booking');
            $table->string('onsite_contact_phone', 20)->nullable()->after('onsite_contact_name');
            $table->string('voice_note_path')->nullable()->after('after_photo_path');
            $table->timestamp('warranty_expires_at')->nullable()->after('completed_at');
            $table->timestamp('warranty_claimed_at')->nullable()->after('warranty_expires_at');
            $table->text('warranty_claim_reason')->nullable()->after('warranty_claimed_at');
        });

        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->string('promo_code', 40)->nullable()->after('amount_ghs');
            $table->decimal('fee_discount_ghs', 10, 2)->default(0.00)->after('promo_code');
        });
    }

    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropColumn([
                'promo_code',
                'fee_discount_ghs',
                'is_third_party_booking',
                'onsite_contact_name',
                'onsite_contact_phone',
                'voice_note_path',
                'warranty_expires_at',
                'warranty_claimed_at',
                'warranty_claim_reason',
            ]);
        });

        Schema::table('escrow_transactions', function (Blueprint $table) {
            $table->dropColumn(['promo_code', 'fee_discount_ghs']);
        });
    }
};
