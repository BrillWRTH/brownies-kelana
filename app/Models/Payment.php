<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $gateway
 * @property string $payment_method
 * @property string|null $channel_label
 * @property string|null $midtrans_order_id
 * @property string|null $snap_token
 * @property string|null $snap_redirect_url
 * @property string|null $transaction_id
 * @property string|null $va_number
 * @property string|null $va_bank
 * @property string|null $bill_key
 * @property string|null $biller_code
 * @property string|null $qris_url
 * @property string|null $qris_string
 * @property string|null $proof_path
 * @property Carbon|null $proof_uploaded_at
 * @property string|null $sender_name
 * @property string|null $customer_payment_note
 * @property int $amount
 * @property string $status
 * @property Carbon|null $expires_at
 * @property Carbon|null $paid_at
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $rejection_reason
 * @property array<string, mixed>|null $raw_response
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Order $order
 * @property-read User|null $verifier
 *
 * @mixin Builder<Payment>
 */
class Payment extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'gateway',
        'payment_method',
        'channel_label',
        'midtrans_order_id',
        'snap_token',
        'snap_redirect_url',
        'transaction_id',
        'va_number',
        'va_bank',
        'bill_key',
        'biller_code',
        'qris_url',
        'qris_string',
        'proof_path',
        'proof_uploaded_at',
        'sender_name',
        'customer_payment_note',
        'amount',
        'status',
        'expires_at',
        'paid_at',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'raw_response',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'proof_uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    /**
     * Relasi ke pesanan induk.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi ke admin yang memverifikasi atau menolak bukti pembayaran.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
