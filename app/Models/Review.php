<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int $user_id
 * @property int $product_id
 * @property int $rating
 * @property string|null $comment
 * @property string $moderation_status
 * @property string|null $hide_reason
 * @property bool $is_featured_home
 * @property string|null $admin_reply
 * @property Carbon|null $admin_replied_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Order $order
 * @property-read User $user
 * @property-read Product $product
 *
 * @mixin Builder<Review>
 */
class Review extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'product_id',
        'rating',
        'comment',
        'moderation_status',
        'hide_reason',
        'is_featured_home',
        'admin_reply',
        'admin_replied_at',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_featured_home' => 'boolean',
            'admin_replied_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke pesanan asal ulasan.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi ke pelanggan pemberi ulasan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke produk utama yang diulas.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
