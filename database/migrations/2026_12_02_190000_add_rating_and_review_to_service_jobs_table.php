<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_jobs', function (Blueprint $table): void {
            $table->unsignedTinyInteger('rating')->nullable()->after('completed_at');
            $table->string('review_comment', 250)->nullable()->after('rating');
            $table->timestamp('reviewed_at')->nullable()->after('review_comment');
            $table->index(['artisan_id', 'rating'], 'service_jobs_artisan_rating_idx');
        });
    }

    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table): void {
            $table->dropIndex('service_jobs_artisan_rating_idx');
            $table->dropColumn(['rating', 'review_comment', 'reviewed_at']);
        });
    }
};
