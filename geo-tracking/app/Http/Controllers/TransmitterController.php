<?php

namespace App\Http\Controllers;

use App\Models\FleetTrip;
use App\Models\TripPing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransmitterController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('transmitter', [
            'peerUser' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->is_admin ? 'admin' : 'driver',
                'vehicleCode' => $user->vehicle_code,
            ] : null,
        ]);
    }

    /**
     * Start a trip and optionally store an initial GPS/dash-cam snapshot.
     */
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_code' => ['required', 'string', 'max:64'],
            'driver_name' => ['required', 'string', 'max:120'],
            'cargo_note' => ['nullable', 'string', 'max:255'],
            'interval_seconds' => ['required', 'integer', 'min:1', 'max:3600'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'image_base64' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        $now = now();
        $hasCoords = isset($validated['latitude'], $validated['longitude']);

        $trip = FleetTrip::create([
            'vehicle_code' => strtoupper(trim($validated['vehicle_code'])),
            'driver_name' => trim($validated['driver_name']),
            'cargo_note' => isset($validated['cargo_note']) ? trim($validated['cargo_note']) : null,
            'status' => FleetTrip::STATUS_LIVE,
            'interval_seconds' => (int) $validated['interval_seconds'],
            'started_at' => $now,
            'last_ping_at' => $hasCoords ? $now : null,
            'duration_seconds' => 0,
            'distance_meters' => 0,
            'start_lat' => $hasCoords ? (float) $validated['latitude'] : null,
            'start_lng' => $hasCoords ? (float) $validated['longitude'] : null,
            'current_lat' => $hasCoords ? (float) $validated['latitude'] : null,
            'current_lng' => $hasCoords ? (float) $validated['longitude'] : null,
            'current_speed_kmh' => $validated['speed_kmh'] ?? null,
            'current_heading' => $validated['heading'] ?? null,
            'ping_count' => 0,
            'session_token' => Str::random(48),
        ]);

        $ping = null;
        if ($hasCoords) {
            $imagePath = $this->storeDashcamImage($request, $trip->id);
            $ping = TripPing::create([
                'fleet_trip_id' => $trip->id,
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
                'accuracy' => $validated['accuracy'] ?? null,
                'speed_kmh' => $validated['speed_kmh'] ?? null,
                'heading' => $validated['heading'] ?? null,
                'image_path' => $imagePath,
                'recorded_at' => $now,
            ]);

            $trip->update([
                'latest_image_path' => $imagePath,
                'ping_count' => 1,
            ]);
        }

        return response()->json([
            'status' => 'OK',
            'trip_id' => $trip->id,
            'session_token' => $trip->session_token,
            'ingest_url' => route('api.trips.ping', ['trip' => $trip->id], false),
            'trip' => $trip->fresh()->toFleetSummary(),
            'ping' => $ping?->toTracePoint(),
        ], 201);
    }

    public function ping(Request $request, FleetTrip $trip): JsonResponse
    {
        if (! $this->verifySessionToken($request, $trip)) {
            return response()->json(['status' => 'ERROR', 'message' => 'Invalid session token.'], 403);
        }

        if ($trip->status === FleetTrip::STATUS_FINISHED) {
            return response()->json(['status' => 'ERROR', 'message' => 'Trip is already finished.'], 409);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'interval_seconds' => ['nullable', 'integer', 'min:1', 'max:3600'],
            'image_base64' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'image', 'max:4096'],
        ]);

        $now = now();
        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        $addedMeters = 0;
        if ($trip->current_lat !== null && $trip->current_lng !== null) {
            $segment = FleetTrip::haversineMeters($trip->current_lat, $trip->current_lng, $lat, $lng);
            if ($segment >= 0.5 && $segment <= 50000) {
                $addedMeters = (int) round($segment);
            }
        }

        $imagePath = $this->storeDashcamImage($request, $trip->id);

        $ping = TripPing::create([
            'fleet_trip_id' => $trip->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy' => $validated['accuracy'] ?? null,
            'speed_kmh' => $validated['speed_kmh'] ?? null,
            'heading' => $validated['heading'] ?? null,
            'image_path' => $imagePath,
            'recorded_at' => $now,
        ]);

        $elapsed = $trip->started_at
            ? max(0, (int) ($now->getTimestamp() - $trip->started_at->getTimestamp()))
            : $trip->duration_seconds;

        $trip->update([
            'status' => FleetTrip::STATUS_LIVE,
            'interval_seconds' => isset($validated['interval_seconds'])
                ? (int) $validated['interval_seconds']
                : $trip->interval_seconds,
            'start_lat' => $trip->start_lat ?? $lat,
            'start_lng' => $trip->start_lng ?? $lng,
            'current_lat' => $lat,
            'current_lng' => $lng,
            'current_speed_kmh' => $validated['speed_kmh'] ?? $trip->current_speed_kmh,
            'current_heading' => $validated['heading'] ?? $trip->current_heading,
            'latest_image_path' => $imagePath ?? $trip->latest_image_path,
            'last_ping_at' => $now,
            'duration_seconds' => $elapsed,
            'distance_meters' => $trip->distance_meters + $addedMeters,
            'ping_count' => $trip->ping_count + 1,
        ]);

        return response()->json([
            'status' => 'OK',
            'trip' => $trip->fresh()->toFleetSummary(),
            'ping' => $ping->toTracePoint(),
        ]);
    }

    public function pause(Request $request, FleetTrip $trip): JsonResponse
    {
        if (! $this->verifySessionToken($request, $trip)) {
            return response()->json(['status' => 'ERROR', 'message' => 'Invalid session token.'], 403);
        }

        if ($trip->status === FleetTrip::STATUS_FINISHED) {
            return response()->json(['status' => 'ERROR', 'message' => 'Trip is already finished.'], 409);
        }

        $nextStatus = $trip->status === FleetTrip::STATUS_PAUSED
            ? FleetTrip::STATUS_LIVE
            : FleetTrip::STATUS_PAUSED;

        $elapsed = $trip->started_at
            ? max(0, (int) (now()->getTimestamp() - $trip->started_at->getTimestamp()))
            : $trip->duration_seconds;

        $trip->update([
            'status' => $nextStatus,
            'duration_seconds' => $elapsed,
        ]);

        return response()->json([
            'status' => 'OK',
            'trip' => $trip->fresh()->toFleetSummary(),
        ]);
    }

    public function stop(Request $request, FleetTrip $trip): JsonResponse
    {
        if (! $this->verifySessionToken($request, $trip)) {
            return response()->json(['status' => 'ERROR', 'message' => 'Invalid session token.'], 403);
        }

        $now = now();
        $elapsed = $trip->started_at
            ? max(0, (int) ($now->getTimestamp() - $trip->started_at->getTimestamp()))
            : $trip->duration_seconds;

        $trip->update([
            'status' => FleetTrip::STATUS_FINISHED,
            'finished_at' => $now,
            'duration_seconds' => $elapsed,
        ]);

        return response()->json([
            'status' => 'OK',
            'trip' => $trip->fresh()->toFleetSummary(),
        ]);
    }

    private function verifySessionToken(Request $request, FleetTrip $trip): bool
    {
        $token = (string) ($request->input('session_token') ?: $request->header('X-Trip-Token', ''));

        return $token !== '' && hash_equals($trip->session_token, $token);
    }

    /**
     * Save either an uploaded image file or a base64 data URI using FleetTrip::generateSmartPath (local or S3 via .env).
     */
    private function storeDashcamImage(Request $request, int $tripId): ?string
    {
        if ($request->hasFile('image')) {
            return FleetTrip::storeDashcamUploadedFile($request->file('image'), $tripId);
        }

        $dataUri = trim((string) $request->input('image_base64', ''));
        if ($dataUri === '') {
            return null;
        }

        if (! preg_match('/^data:image\/(jpe?g|png|webp|gif);base64,/i', $dataUri, $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $encoded = substr($dataUri, strpos($dataUri, ',') + 1);
        $encoded = str_replace(' ', '+', $encoded);
        $binary = base64_decode($encoded, true);

        if ($binary === false || strlen($binary) > 3 * 1024 * 1024) {
            return null;
        }

        return FleetTrip::storeDashcamBinary($binary, $tripId, $ext);
    }
}
