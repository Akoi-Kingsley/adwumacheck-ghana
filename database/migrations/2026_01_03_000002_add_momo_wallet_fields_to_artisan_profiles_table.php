<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->string('momo_provider', 32)->nullable()->after('is_available');
            $table->string('momo_number', 20)->nullable()->after('momo_provider');
            $table->string('momo_account_name', 120)->nullable()->after('momo_number');
        });
    }

    public function down(): void
    {
        Schema::table('artisan_profiles', function (Blueprint $table) {
            $table->dropColumn(['momo_provider', 'momo_number', 'momo_account_name']);
        });
    }
};
