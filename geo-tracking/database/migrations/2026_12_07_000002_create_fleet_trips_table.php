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
        Schema::create('fleet_trips', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_code', 64)->index();
            $table->string('driver_name', 120);
            $table->string('cargo_note', 255)->nullable();
            $table->string('status', 20)->default('live')->index(); // live, paused, finished
            $table->unsignedSmallInteger('interval_seconds')->default(5);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('last_ping_at')->nullable()->index();

            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('distance_meters')->default(0);

            $table->decimal('start_lat', 10, 7)->nullable();
            $table->decimal('start_lng', 10, 7)->nullable();
            $table->decimal('current_lat', 10, 7)->nullable();
            $table->decimal('current_lng', 10, 7)->nullable();
            $table->decimal('current_speed_kmh', 6, 2)->nullable();
            $table->decimal('current_heading', 6, 2)->nullable();

            $table->string('latest_image_path', 255)->nullable();
            $table->unsignedInteger('ping_count')->default(0);
            $table->string('session_token', 64)->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fleet_trips');
    }
};
