<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Also supports hosts that deploy via Git without Artisan access.
        if (Schema::hasTable('tour_audience_jobs')) return;
        Schema::create('tour_audience_jobs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('master_id');
            $table->unsignedBigInteger('user_id');
            $table->string('point');
            $table->string('point_key', 64);
            $table->string('version', 64);
            $table->string('state', 16)->default('pending')->index();
            $table->string('error')->nullable();
            $table->unsignedBigInteger('listing_id')->nullable()->unique();
            $table->timestamps();
            $table->unique(['master_id','point_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_audience_jobs');
    }
};
