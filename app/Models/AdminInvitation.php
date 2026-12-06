<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminInvitation extends Model
{
    public const STATUS_PENDING_CREATOR = 'pending_creator';

    public const STATUS_PENDING_INVITEE = 'pending_invitee';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invited_by',
        'name',
        'email',
        'status',
        'creator_token_hash',
        'creator_verified_at',
        'invitee_token_hash',
        'invitee_verified_at',
        'expires_at',
    ];

    /**
     * Konversi tipe atribut tanggal.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'creator_verified_at' => 'datetime',
            'invitee_verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke admin pembuat undangan.
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Memeriksa apakah tahap undangan saat ini sudah kedaluwarsa.
     */
    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    /**
     * Label status berbahasa Indonesia untuk tampilan panel admin.
     */
    public function statusLabel(): string
    {
        if (in_array($this->status, [self::STATUS_PENDING_CREATOR, self::STATUS_PENDING_INVITEE], true) && $this->isExpired()) {
            return 'Kedaluwarsa';
        }

        return match ($this->status) {
            self::STATUS_PENDING_CREATOR => 'Menunggu Verifikasi 1 (Pembuat)',
            self::STATUS_PENDING_INVITEE => 'Menunggu Verifikasi 2 (Admin Baru)',
            self::STATUS_COMPLETED => 'Aktif',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
