<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manager_lists', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->string('physical_rating', 32)->nullable();
            $table->string('tour_level', 32)->nullable();
            $table->json('available_months')->nullable();
            $table->json('activity_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('manager_lists', function (Blueprint $table) {
            $table->dropColumn(['duration_days', 'physical_rating', 'tour_level', 'available_months', 'activity_ids']);
        });
    }
};
