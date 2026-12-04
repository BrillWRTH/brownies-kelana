<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $address
 * @property string|null $maps_url
 * @property string|null $operating_info
 * @property float|null $latitude
 * @property float|null $longitude
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Order> $orders
 *
 * @mixin Builder<PickupLocation>
 */
class PickupLocation extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'address',
        'maps_url',
        'operating_info',
        'latitude',
        'longitude',
        'is_active',
        'sort_order',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Relasi ke pesanan yang mengambil di lokasi pickup ini.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
