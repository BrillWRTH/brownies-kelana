<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon|null $date
 * @property string $service_type
 * @property string $origin_address
 * @property string $destination_address
 * @property float $origin_latitude
 * @property float $origin_longitude
 * @property float $destination_latitude
 * @property float $destination_longitude
 * @property float $distance_km
 * @property int $actual_gosend_price
 * @property int|null $estimated_internal_price
 * @property int|null $price_difference
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 *
 * @mixin Builder<GosendCalibration>
 */
class GosendCalibration extends Model
{
    use HasFactory;

    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'date',
        'service_type',
        'origin_address',
        'destination_address',
        'origin_latitude',
        'origin_longitude',
        'destination_latitude',
        'destination_longitude',
        'distance_km',
        'actual_gosend_price',
        'estimated_internal_price',
        'price_difference',
        'notes',
        'created_by',
    ];

    /**
     * Casting tipe data kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'origin_latitude' => 'float',
            'origin_longitude' => 'float',
            'destination_latitude' => 'float',
            'destination_longitude' => 'float',
            'distance_km' => 'float',
            'actual_gosend_price' => 'integer',
            'estimated_internal_price' => 'integer',
            'price_difference' => 'integer',
        ];
    }

    /**
     * Relasi ke admin pembuat data kalibrasi.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

