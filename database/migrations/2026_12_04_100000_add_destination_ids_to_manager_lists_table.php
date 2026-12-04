<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manager_lists', function (Blueprint $table) {
            $table->json('destination_ids')->nullable()->after('category_ids');
        });
    }

    public function down(): void
    {
        Schema::table('manager_lists', function (Blueprint $table) {
            $table->dropColumn('destination_ids');
        });
    }
};
