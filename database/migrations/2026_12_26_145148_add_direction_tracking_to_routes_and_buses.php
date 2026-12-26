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
        Schema::table('routes', function (Blueprint $table) {
            $table->unsignedBigInteger('pair_route_id')->nullable()->after('direction');
            $table->foreign('pair_route_id')->references('id')->on('routes')->nullOnDelete();
        });

        Schema::table('buses', function (Blueprint $table) {
            $table->string('current_direction', 16)->nullable()->after('route_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buses', function (Blueprint $table) {
            $table->dropColumn('current_direction');
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->dropForeign(['pair_route_id']);
            $table->dropColumn('pair_route_id');
        });
    }
};
