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
        Schema::create('artisan_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('trade', 100);
            $table->string('corridor', 100);
            $table->string('primary_area', 100);
            $table->string('ghana_card_number', 32)->unique();
            $table->string('vetting_status', 20)->default('pending');
            $table->text('bio')->nullable();
            $table->decimal('starting_price_ghs', 10, 2);
            $table->decimal('max_estimate_ghs', 10, 2);
            $table->json('whats_included');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['vetting_status', 'corridor', 'primary_area'], 'artisan_vetting_location_idx');
            $table->index(['vetting_status', 'trade'], 'artisan_vetting_trade_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('artisan_profiles');
    }
};
