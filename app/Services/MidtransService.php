<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

class MidtransService
{
    private bool $initialized = false;

    private function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        $serverKey = Config::get('services.midtrans.server_key');
        if (! $serverKey) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        MidtransConfig::$serverKey = $serverKey;
        MidtransConfig::$isProduction = (bool) Config::get('services.midtrans.is_production', false);
        MidtransConfig::$isSanitized = (bool) Config::get('services.midtrans.is_sanitized', true);
        MidtransConfig::$is3ds = (bool) Config::get('services.midtrans.is_3ds', true);

        $this->initialized = true;
    }

    /**
     * Membuat transaksi Snap Midtrans untuk pesanan dan menyimpan token ke catatan pembayaran.
     *
     * @return array{token: string, redirect_url: string}
     */
    public function createSnapTransaction(Order $order, bool $forceFreshOrderId = false): array
    {
        $this->initialize();

        $midtransOrderId = $forceFreshOrderId
            ? $this->freshMidtransOrderId($order)
            : $this->midtransOrderId($order);

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => (int) $order->total_amount,
            ],
            'enabled_payments' => ['other_qris'],
            'item_details' => $this->buildItemDetails($order),
            'customer_details' => $this->buildCustomerDetails($order),
            'expiry' => $this->buildExpiry($order),
            'callbacks' => [
                'finish' => route('payments.check-status', $order),
            ],
        ];

        try {
            $snap = $this->requestSnapTransaction($payload);
        } catch (\Throwable $exception) {
            $msg = strtolower($exception->getMessage());
            $isDuplicateOrderId = ! $forceFreshOrderId && (str_contains($msg, 'order_id') || str_contains($msg, 'already'));

            if ($isDuplicateOrderId) {
                $midtransOrderId = $this->freshMidtransOrderId($order);
                $payload['transaction_details']['order_id'] = $midtransOrderId;

                try {
                    $snap = $this->requestSnapTransaction($payload);
                } catch (\Throwable $retryException) {
                    Log::error('Gagal membuat ulang transaksi Snap Midtrans untuk pesanan '.$order->order_number.': '.$retryException->getMessage());
                    throw new RuntimeException('Gagal membuat transaksi pembayaran Midtrans. Silakan coba lagi atau hubungi penjual.', 0, $retryException);
                }
            } else {
                $shouldRetryPlain = in_array('enabled_payments', array_keys($payload), true)
                    && (str_contains($msg, 'payment') || str_contains($msg, 'channel') || str_contains($msg, 'enabled_payments'));

                if ($shouldRetryPlain) {
                    unset($payload['enabled_payments']);

                    try {
                        $snap = $this->requestSnapTransaction($payload);
                    } catch (\Throwable $fallbackException) {
                        Log::error('Gagal membuat transaksi Snap Midtrans untuk pesanan '.$order->order_number.': '.$fallbackException->getMessage());
                        throw new RuntimeException('Gagal membuat transaksi pembayaran Midtrans. Silakan coba lagi atau hubungi penjual.', 0, $fallbackException);
                    }
                } else {
                    Log::error('Gagal membuat transaksi Snap Midtrans untuk pesanan '.$order->order_number.': '.$exception->getMessage());
                    throw new RuntimeException('Gagal membuat transaksi pembayaran Midtrans. Silakan coba lagi atau hubungi penjual.', 0, $exception);
                }
            }
        }

        $token = $snap['token'] ?? null;
        $redirectUrl = $snap['redirect_url'] ?? null;

        if (! $token) {
            Log::error('Snap token kosong untuk pesanan '.$order->order_number.': '.json_encode($snap));
            throw new RuntimeException('Respons Snap Midtrans tidak valid.');
        }

        $payment = $order->latestPayment;

        if (! $payment) {
            $payment = Payment::create([
                'order_id' => $order->id,
                'gateway' => 'midtrans_snap',
                'payment_method' => 'midtrans_snap',
                'channel_label' => 'QRIS Midtrans',
                'qris_url' => null,
                'amount' => $order->total_amount,
                'status' => 'pending',
                'expires_at' => $order->payment_deadline_at,
            ]);
        }

        $payment->update([
            'gateway' => 'midtrans_snap',
            'payment_method' => 'midtrans_snap',
            'channel_label' => 'QRIS Midtrans',
            'qris_url' => null,
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $token,
            'snap_redirect_url' => $redirectUrl,
            'amount' => $order->total_amount,
            'status' => 'pending',
            'expires_at' => $order->payment_deadline_at,
            'raw_response' => array_merge((array) $snap, ['kelana_qris_direct' => true]),
        ]);

        return [
            'token' => $token,
            'redirect_url' => (string) $redirectUrl,
        ];
    }

    /**
     * Mengambil status transaksi terbaru dari server Midtrans.
     *
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $midtransOrderId): array
    {
        $this->initialize();

        return (array) Transaction::status($midtransOrderId);
    }

    /**
     * Mengirim permintaan pembuatan Snap token ke API Midtrans.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function requestSnapTransaction(array $payload): array
    {
        return (array) Snap::createTransaction($payload);
    }

    /**
     * Memverifikasi signature key webhook Midtrans.
     */
    public function verifyWebhookSignature(array $payload, string $signatureKey): bool
    {
        $serverKey = Config::get('services.midtrans.server_key');
        if (! $serverKey || ! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'])) {
            return false;
        }

        $input = $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey;
        $expectedSignature = hash('sha512', $input);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Memetakan status transaksi Midtrans ke status pembayaran internal pesanan.
     */
    public function mapStatusToPaymentStatus(string $midtransStatus): string
    {
        return match (strtolower($midtransStatus)) {
            'capture', 'settlement' => 'lunas',
            'pending' => 'belum_dibayar',
            'deny', 'failure' => 'gagal',
            'cancel' => 'dibatalkan',
            'expire' => 'kedaluwarsa',
            'refund', 'partial_refund' => 'refund',
            default => 'belum_dibayar',
        };
    }

    /**
     * Memetakan status transaksi Midtrans ke status record pembayaran.
     */
    public function mapStatusToPaymentRecordStatus(string $midtransStatus): string
    {
        return match (strtolower($midtransStatus)) {
            'capture', 'settlement' => 'settlement',
            'pending' => 'pending',
            'deny', 'failure' => 'failure',
            'cancel' => 'cancel',
            'expire' => 'expire',
            'refund', 'partial_refund' => 'refund',
            default => 'pending',
        };
    }

    /**
     * ID pesanan yang dikirim ke Midtrans (unik & dapat dilacak).
     */
    public function midtransOrderId(Order $order): string
    {
        return $order->order_number.'-'.$order->id;
    }

    /**
     * ID pesanan Midtrans baru dengan suffix waktu saat pelanggan mengganti metode / membuat ulang token Snap.
     */
    protected function freshMidtransOrderId(Order $order): string
    {
        return $this->midtransOrderId($order).'-'.now()->format('His').'-'.random_int(10, 99);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildItemDetails(Order $order): array
    {
        $items = [];

        foreach ($order->items as $item) {
            $items[] = [
                'id' => (string) ($item->product_variant_id ? 'V'.$item->product_variant_id : 'P'.$item->product_id),
                'price' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'name' => mb_substr(trim($item->product_name.($item->variant_name ? ' - '.$item->variant_name : '')), 0, 50),
            ];
        }

        if ((int) $order->shipping_fee > 0) {
            $items[] = [
                'id' => 'SHIPPING',
                'price' => (int) $order->shipping_fee,
                'quantity' => 1,
                'name' => 'Ongkos Kirim',
            ];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCustomerDetails(Order $order): array
    {
        $address = $order->delivery_address ?: ($order->pickupLocation?->address ?? '-');

        return [
            'first_name' => mb_substr($order->customer_name, 0, 20),
            'email' => $order->customer_email,
            'phone' => $order->customer_phone,
            'billing_address' => [
                'first_name' => mb_substr($order->customer_name, 0, 20),
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
                'address' => $address,
            ],
            'shipping_address' => [
                'first_name' => mb_substr($order->recipient_name, 0, 20),
                'email' => $order->customer_email,
                'phone' => $order->recipient_phone,
                'address' => $address,
            ],
        ];
    }

    /**
     * Batas waktu pembayaran Snap dalam menit.
     *
     * @return array{unit: string, duration: int}
     */
    private function buildExpiry(Order $order): array
    {
        $minutes = 30;
        if ($order->payment_deadline_at) {
            $minutes = (int) ceil(max(1, now()->diffInMinutes($order->payment_deadline_at, false)));
        }

        return [
            'unit' => 'minutes',
            'duration' => max(1, min($minutes, 1440)),
        ];
    }
}
