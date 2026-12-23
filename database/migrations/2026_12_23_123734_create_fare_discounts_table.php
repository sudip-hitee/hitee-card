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
        Schema::create('fare_discounts', function (Blueprint $table) {
            $table->id();
            // Matches kyc_verifications.kyc_type enum values — key-matched,
            // not a foreign key (see ADR note in FareDiscount model).
            $table->string('kyc_type');
            // NULL vehicle type means the rule applies to every vehicle type.
            $table->string('vehicle_type')->nullable();
            $table->unsignedTinyInteger('percent');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['kyc_type', 'vehicle_type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fare_discounts');
    }
};
