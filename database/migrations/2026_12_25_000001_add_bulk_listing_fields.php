<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('manager_lists') && ! Schema::hasColumn('manager_lists', 'is_new')) {
            Schema::table('manager_lists', function (Blueprint $table) {
                $table->boolean('is_new')->default(false)->index();
            });
        }
        if (Schema::hasTable('tour_audience_jobs') && ! Schema::hasColumn('tour_audience_jobs', 'batch_key')) {
            Schema::table('tour_audience_jobs', function (Blueprint $table) {
                $table->string('batch_key', 64)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tour_audience_jobs') && Schema::hasColumn('tour_audience_jobs', 'batch_key')) {
            Schema::table('tour_audience_jobs', function (Blueprint $table) {
                $table->dropColumn('batch_key');
            });
        }
        if (Schema::hasTable('manager_lists') && Schema::hasColumn('manager_lists', 'is_new')) {
            Schema::table('manager_lists', function (Blueprint $table) {
                $table->dropColumn('is_new');
            });
        }
    }
};
