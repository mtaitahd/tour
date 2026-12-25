<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('tour_audience_jobs') && !Schema::hasColumn('tour_audience_jobs','retry_count')) {
            Schema::table('tour_audience_jobs', fn (Blueprint $table) => $table->unsignedTinyInteger('retry_count')->default(0));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tour_audience_jobs') && Schema::hasColumn('tour_audience_jobs','retry_count')) {
            Schema::table('tour_audience_jobs', fn (Blueprint $table) => $table->dropColumn('retry_count'));
        }
    }
};
