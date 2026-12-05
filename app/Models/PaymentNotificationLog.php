<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $payment_id
 * @property int|null $order_id
 * @property string|null $midtrans_order_id
 * @property string|null $transaction_id
 * @property string|null $payment_type
 * @property string|null $transaction_status
 * @property string|null $fraud_status
 * @property int|null $gross_amount
 * @property string|null $signature_key
 * @property array<string, mixed>|null $payload
 * @property string $processing_status
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Payment|null $payment
 * @property-read Order|null $order
 *
 * @mixin Builder<PaymentNotificationLog>
 */
class PaymentNotificationLog extends Model
{
    /**
     * Kolom yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'payment_id',
        'order_id',
        'midtrans_order_id',
        'transaction_id',
        'payment_type',
        'transaction_status',
        'fraud_status',
        'gross_amount',
        'signature_key',
        'payload',
        'processing_status',
        'error_message',
    ];

    /**
     * Konversi tipe data atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'payload' => 'array',
        ];
    }

    /**
     * Relasi ke catatan pembayaran terkait.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Relasi ke pesanan terkait.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
