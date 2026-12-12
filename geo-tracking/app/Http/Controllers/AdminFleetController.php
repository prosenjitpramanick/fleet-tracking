<?php

namespace App\Http\Controllers;

use App\Models\FleetTrip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminFleetController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard');
    }

    public function fleet(Request $request): JsonResponse
    {
        // Auto-close abandoned live sessions whose last ping was > 15 minutes ago
        FleetTrip::where('status', FleetTrip::STATUS_LIVE)
            ->where(function ($query) {
                $query->where('last_ping_at', '<', now()->subMinutes(15))
                    ->orWhere(function ($q) {
                        $q->whereNull('last_ping_at')
                            ->where('started_at', '<', now()->subMinutes(15));
                    });
            })
            ->update([
                'status' => FleetTrip::STATUS_FINISHED,
                'finished_at' => now(),
            ]);

        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $query = FleetTrip::query()->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'paused' THEN 1 ELSE 2 END")
            ->orderByDesc('last_ping_at')
            ->orderByDesc('id');

        if (in_array($statusFilter, [FleetTrip::STATUS_LIVE, FleetTrip::STATUS_PAUSED, FleetTrip::STATUS_FINISHED], true)) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_code', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('cargo_note', 'like', "%{$search}%");
            });
        }

        $trips = $query->limit(100)->get();

        $allCounts = FleetTrip::selectRaw('status, COUNT(*) as count, COALESCE(SUM(distance_meters), 0) as distance, COALESCE(SUM(ping_count), 0) as pings')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $liveCount = (int) ($allCounts[FleetTrip::STATUS_LIVE]->count ?? 0);
        $pausedCount = (int) ($allCounts[FleetTrip::STATUS_PAUSED]->count ?? 0);
        $finishedCount = (int) ($allCounts[FleetTrip::STATUS_FINISHED]->count ?? 0);
        $totalDistance = (int) $allCounts->sum('distance');
        $totalPings = (int) $allCounts->sum('pings');

        return response()->json([
            'trips' => $trips->map->toFleetSummary()->values(),
            'stats' => [
                'total' => $liveCount + $pausedCount + $finishedCount,
                'live' => $liveCount,
                'paused' => $pausedCount,
                'finished' => $finishedCount,
                'total_distance_meters' => $totalDistance,
                'total_pings' => $totalPings,
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function tripTrace(FleetTrip $trip): JsonResponse
    {
        $pings = $trip->pings()->get();

        return response()->json([
            'trip' => $trip->toFleetSummary(),
            'pings' => $pings->map->toTracePoint()->values(),
        ]);
    }

    public function markFinished(FleetTrip $trip): JsonResponse
    {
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

    public function destroy(FleetTrip $trip): JsonResponse
    {
        $paths = $trip->pings()
            ->whereNotNull('image_path')
            ->pluck('image_path')
            ->push($trip->latest_image_path)
            ->filter()
            ->unique()
            ->values()
            ->all();

        FleetTrip::deleteDashcamImages($paths);

        Storage::disk('public')->deleteDirectory("dashcam/{$trip->id}");
        $trip->delete();

        return response()->json(['status' => 'OK']);
    }
}
