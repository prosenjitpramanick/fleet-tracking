<?php

namespace Database\Seeders;

use App\Models\FleetTrip;
use App\Models\TripPing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@fleet.local'],
            [
                'name' => 'Fleet Admin',
                'password' => Hash::make('admin12345'),
                'is_admin' => true,
                'vehicle_code' => null,
            ]
        );

        User::updateOrCreate(
            ['email' => 'driver1@fleet.local'],
            [
                'name' => 'Driver One',
                'password' => Hash::make('driver12345'),
                'is_admin' => false,
                'vehicle_code' => 'TRK-204',
            ]
        );

        User::updateOrCreate(
            ['email' => 'driver2@fleet.local'],
            [
                'name' => 'Driver Two',
                'password' => Hash::make('driver12345'),
                'is_admin' => false,
                'vehicle_code' => 'TRK-309',
            ]
        );

        // Seed one sample historical cargo trip so the admin map has initial context on first login
        if (FleetTrip::count() === 0) {
            $startedAt = now()->subMinutes(28);
            $trip = FleetTrip::create([
                'vehicle_code' => 'CARGO-101',
                'driver_name' => 'Marcus Vance (Demo)',
                'cargo_note' => 'Medical Cold-Chain Express — Route I-95',
                'status' => FleetTrip::STATUS_FINISHED,
                'interval_seconds' => 5,
                'started_at' => $startedAt,
                'finished_at' => now()->subMinutes(12),
                'last_ping_at' => now()->subMinutes(12),
                'duration_seconds' => 960,
                'distance_meters' => 4820,
                'start_lat' => 40.7128000,
                'start_lng' => -74.0060000,
                'current_lat' => 40.7418950,
                'current_lng' => -73.9893080,
                'current_speed_kmh' => 42.5,
                'current_heading' => 28.0,
                'ping_count' => 5,
                'session_token' => Str::random(48),
            ]);

            $waypoints = [
                [40.7128000, -74.0060000, 35.0, 22.0, 0],
                [40.7195000, -74.0021000, 44.0, 25.0, 240],
                [40.7271000, -73.9974000, 48.5, 29.0, 480],
                [40.7346000, -73.9930000, 46.0, 27.0, 720],
                [40.7418950, -73.9893080, 42.5, 28.0, 960],
            ];

            foreach ($waypoints as [$lat, $lng, $speed, $heading, $offset]) {
                TripPing::create([
                    'fleet_trip_id' => $trip->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'accuracy' => 8.5,
                    'speed_kmh' => $speed,
                    'heading' => $heading,
                    'image_path' => null,
                    'recorded_at' => $startedAt->copy()->addSeconds($offset),
                ]);
            }
        }
    }
}
