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
        Schema::create('external_transit_stops', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('external_id', 64);
            $table->string('name');
            $table->string('slug')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('type', 32)->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index(['latitude', 'longitude']);
        });

        Schema::create('external_transit_routes', function (Blueprint $table) {
            $table->id();
            $table->string('source', 32);
            $table->string('external_id', 64);
            $table->string('slug')->nullable();
            $table->string('name');
            $table->string('color', 8)->nullable();
            $table->string('mode', 24)->nullable();
            $table->string('operator_name')->nullable();
            $table->boolean('is_loop')->default(false);
            $table->unsignedInteger('distance_meters')->nullable();
            $table->unsignedInteger('duration_mins')->nullable();
            $table->json('directions')->nullable();
            $table->json('stops')->nullable();
            $table->string('payload_hash', 32)->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('external_transit_routes');
        Schema::dropIfExists('external_transit_stops');
    }
};
