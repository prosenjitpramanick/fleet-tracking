<?php

namespace App\Models;

use App\Services\S3DashcamService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FleetTrip extends Model
{
    use HasFactory;

    public const STATUS_LIVE = 'live';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_FINISHED = 'finished';

    protected $fillable = [
        'vehicle_code',
        'driver_name',
        'cargo_note',
        'status',
        'interval_seconds',
        'started_at',
        'finished_at',
        'last_ping_at',
        'duration_seconds',
        'distance_meters',
        'start_lat',
        'start_lng',
        'current_lat',
        'current_lng',
        'current_speed_kmh',
        'current_heading',
        'latest_image_path',
        'ping_count',
        'session_token',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'last_ping_at' => 'datetime',
            'interval_seconds' => 'integer',
            'duration_seconds' => 'integer',
            'distance_meters' => 'integer',
            'ping_count' => 'integer',
            'start_lat' => 'float',
            'start_lng' => 'float',
            'current_lat' => 'float',
            'current_lng' => 'float',
            'current_speed_kmh' => 'float',
            'current_heading' => 'float',
        ];
    }

    public function pings(): HasMany
    {
        return $this->hasMany(TripPing::class, 'fleet_trip_id')->orderBy('recorded_at')->orderBy('id');
    }

    public function latestPing(): HasOne
    {
        return $this->hasOne(TripPing::class, 'fleet_trip_id')->latestOfMany('id');
    }

    public function getLatestImageUrlAttribute(): ?string
    {
        return self::resolveDashcamUrl($this->latest_image_path);
    }

    public static function useS3Storage(): bool
    {
        return (bool) config('filesystems.dashcam_use_s3', false);
    }

    public static function resolveDashcamUrl(?string $storedPath): ?string
    {
        if (! $storedPath) {
            return null;
        }

        if (str_starts_with($storedPath, 'http://') || str_starts_with($storedPath, 'https://') || str_starts_with($storedPath, '/')) {
            return $storedPath;
        }

        return '/storage/'.ltrim($storedPath, '/');
    }

    public static function storeDashcamBinary(string $binary, int $tripId, string $ext): ?string
    {
        $prefix = (string) config('filesystems.dashcam_s3_prefix', 'dashcam');
        $baseName = sprintf('trip_%d_frame_%s_%s.%s', $tripId, now()->format('Ymd_His'), Str::lower(Str::random(6)), $ext);
        $smartPath = self::generateSmartPath($baseName, $prefix);

        if (self::useS3Storage()) {
            try {
                $s3Url = app(S3DashcamService::class)->upload($smartPath, $binary, $ext);
                if ($s3Url !== null) {
                    return $s3Url;
                }
                Log::warning('AWS SDK S3 dashcam upload returned null; falling back to local public disk.', ['path' => $smartPath]);
            } catch (\Throwable $e) {
                Log::error('AWS SDK S3 dashcam upload failed; falling back to local public disk.', [
                    'path' => $smartPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Storage::disk('public')->put($smartPath, $binary);

        return $smartPath;
    }

    public static function storeDashcamUploadedFile(UploadedFile $file, int $tripId): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $contents = $file->get();
        if ($contents === false) {
            return null;
        }

        return self::storeDashcamBinary($contents, $tripId, $ext);
    }

    /**
     * Delete stored dash-cam images from either local public disk or AWS S3.
     *
     * @param  array<int, string>  $paths
     */
    public static function deleteDashcamImages(array $paths): void
    {
        $localPaths = [];
        $s3Keys = [];

        foreach ($paths as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                $key = self::extractS3KeyFromUrl($path);
                if ($key !== '') {
                    $s3Keys[] = $key;
                }
            } else {
                $localPaths[] = $path;
            }
        }

        if (! empty($localPaths)) {
            Storage::disk('public')->delete($localPaths);
        }

        if (! empty($s3Keys)) {
            try {
                app(S3DashcamService::class)->deleteKeys($s3Keys);
            } catch (\Throwable $e) {
                Log::error('AWS SDK S3 dashcam delete failed.', ['keys' => $s3Keys, 'error' => $e->getMessage()]);
            }
        }
    }

    private static function extractS3KeyFromUrl(string $url): string
    {
        $awsUrl = rtrim((string) config('filesystems.disks.s3.url', ''), '/');
        if ($awsUrl !== '' && str_starts_with($url, $awsUrl.'/')) {
            return ltrim(substr($url, strlen($awsUrl)), '/');
        }

        $parsedPath = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $bucket = trim((string) config('filesystems.disks.s3.bucket', ''), '/');
        if ($bucket !== '' && str_starts_with($parsedPath, $bucket.'/')) {
            return substr($parsedPath, strlen($bucket) + 1);
        }

        return $parsedPath;
    }

    /**
     * Generate a sharded storage path (e.g. dashcam/YYYYMM/xx/yy/zz/filename) matching LiveStreams::generateSmartPath.
     */
    public static function generateSmartPath(string $path, string $prefix = 'dashcam'): string
    {
        $fileName = basename($path);
        $rand = Str::lower(Str::random(15));
        $pathMd5 = md5(sprintf('%s-%s', $rand, $fileName));

        $f1 = substr($pathMd5, 0, 2);
        $f2 = substr($pathMd5, 2, 2);
        $f3 = substr($pathMd5, 4, 2);
        $datePrefix = date('Ym');

        return sprintf('%s/%s/%s/%s/%s/%s', trim($prefix, '/'), $datePrefix, $f1, $f2, $f3, $fileName);
    }

    /**
     * Calculate Haversine distance in meters between two GPS coordinates.
     */
    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = sin($deltaPhi / 2) * sin($deltaPhi / 2)
            + cos($phi1) * cos($phi2) * sin($deltaLambda / 2) * sin($deltaLambda / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return $earthRadius * $c;
    }

    public function toFleetSummary(): array
    {
        $elapsedSeconds = $this->status === self::STATUS_FINISHED
            ? $this->duration_seconds
            : ($this->started_at ? max(0, now()->diffInSeconds($this->started_at, false) * -1) : $this->duration_seconds);

        // Ensure positive elapsed time cleanly using timestamps
        if ($this->status !== self::STATUS_FINISHED && $this->started_at) {
            $elapsedSeconds = max(0, (int) (now()->getTimestamp() - $this->started_at->getTimestamp()));
        }

        return [
            'id' => $this->id,
            'vehicle_code' => $this->vehicle_code,
            'driver_name' => $this->driver_name,
            'cargo_note' => $this->cargo_note,
            'status' => $this->status,
            'interval_seconds' => $this->interval_seconds,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'last_ping_at' => $this->last_ping_at?->toIso8601String(),
            'last_ping_human' => $this->last_ping_at?->diffForHumans(),
            'duration_seconds' => $elapsedSeconds,
            'distance_meters' => $this->distance_meters,
            'start_lat' => $this->start_lat,
            'start_lng' => $this->start_lng,
            'current_lat' => $this->current_lat,
            'current_lng' => $this->current_lng,
            'current_speed_kmh' => $this->current_speed_kmh,
            'current_heading' => $this->current_heading,
            'latest_image_url' => $this->latest_image_url,
            'ping_count' => $this->ping_count,
        ];
    }
}
