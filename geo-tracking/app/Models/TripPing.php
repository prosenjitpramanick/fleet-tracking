<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TripPing extends Model
{
    use HasFactory;

    protected $fillable = [
        'fleet_trip_id',
        'latitude',
        'longitude',
        'accuracy',
        'speed_kmh',
        'heading',
        'image_path',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy' => 'float',
            'speed_kmh' => 'float',
            'heading' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(FleetTrip::class, 'fleet_trip_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return FleetTrip::resolveDashcamUrl($this->image_path);
    }

    public function toTracePoint(): array
    {
        return [
            'id' => $this->id,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
            'accuracy' => $this->accuracy,
            'speed_kmh' => $this->speed_kmh,
            'heading' => $this->heading,
            'image_url' => $this->image_url,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'recorded_time' => $this->recorded_at?->format('H:i:s'),
        ];
    }
}
