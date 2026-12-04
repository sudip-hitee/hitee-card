<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buses', function (Blueprint $table) {
            $table->unsignedBigInteger('fleet_vehicle_id')->nullable()->after('active_fare_id');
            $table->unique('fleet_vehicle_id');
        });

        Schema::table('bus_locations', function (Blueprint $table) {
            $table->unsignedBigInteger('fleet_position_id')->nullable()->after('bus_id');
            $table->boolean('is_approximate')->default(false)->after('speed');
            $table->unique('fleet_position_id');
        });
    }

    public function down(): void
    {
        Schema::table('bus_locations', function (Blueprint $table) {
            $table->dropUnique(['fleet_position_id']);
            $table->dropColumn(['fleet_position_id', 'is_approximate']);
        });

        Schema::table('buses', function (Blueprint $table) {
            $table->dropUnique(['fleet_vehicle_id']);
            $table->dropColumn('fleet_vehicle_id');
        });
    }
};
