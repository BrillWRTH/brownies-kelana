<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $order_id
 * @property string $audience
 * @property string $category
 * @property string $channel
 * @property string $title
 * @property string $message
 * @property string $delivery_status
 * @property string|null $action_url
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Order|null $order
 *
 * @mixin Builder<UserNotification>
 */
class UserNotification extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'order_id',
        'audience',
        'category',
        'channel',
        'title',
        'message',
        'delivery_status',
        'action_url',
        'read_at',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke akun penerima notifikasi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke pesanan terkait notifikasi.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
