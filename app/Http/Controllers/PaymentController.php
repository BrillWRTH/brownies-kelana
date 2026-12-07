<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotificationLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\UserNotification;
use App\Notifications\OrderLifecycleNotification;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    /**
     * Menampilkan halaman pembayaran Midtrans Snap untuk pesanan website.
     */
    public function show(Order $order): View|RedirectResponse
    {
        // 1. Pastikan pesanan ini adalah milik pelanggan yang sedang login
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        // 2. Periksa batas waktu pembayaran dan sinkronkan status terbaru dari DB
        $order->expireIfPastDeadline();
        $order->refresh();
        $order->load(['items', 'pickupLocation', 'latestPayment']);
        $payment = $order->latestPayment;

        // 3. Arahkan ke halaman hasil bila status pembayaran sudah final
        if (in_array($order->payment_status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal'], true)) {
            return redirect()->route('payments.result', [
                'order' => $order,
                'state' => $this->resolveResultState($order->payment_status),
            ]);
        }

        // 4. Pastikan setiap pesanan website memiliki token QRIS Midtrans langsung (auto-upgrade token lama)
        $snapError = null;
        $needsQrisDirectToken = ! $payment
            || $payment->gateway !== 'midtrans_snap'
            || empty($payment->snap_token)
            || empty($payment->raw_response['kelana_qris_direct']);

        if ($needsQrisDirectToken) {
            try {
                $forceFresh = (bool) ($payment && ! empty($payment->snap_token));
                app(MidtransService::class)->createSnapTransaction($order, $forceFresh);
                $order->refresh();
                $payment = $order->latestPayment;
            } catch (Throwable $exception) {
                $snapError = $exception->getMessage();
                Log::warning('Gagal membuat Snap token untuk pesanan '.$order->order_number.': '.$exception->getMessage());
            }
        }

        $storeSetting = StoreSetting::current();
        $midtransClientKey = (string) config('services.midtrans.client_key');
        $isProduction = (bool) config('services.midtrans.is_production', false);

        $waMessage = "Halo Admin Brownies Kelana, saya butuh bantuan pembayaran Midtrans untuk:\n"
            ."• No. Pesanan: {$order->order_number}\n"
            ."• Nama: {$order->customer_name}\n"
            .'• Total Tagihan: Rp '.number_format($order->total_amount, 0, ',', '.')."\n"
            .'Mohon bantuannya ya. Terima kasih!';
        $sellerWhatsappUrl = $storeSetting->whatsappUrl($waMessage);

        return view('payments.show', compact(
            'order',
            'payment',
            'storeSetting',
            'midtransClientKey',
            'isProduction',
            'snapError',
            'sellerWhatsappUrl'
        ));
    }

    /**
     * Membuat ulang Snap token Midtrans baru agar pelanggan dapat mengganti metode pembayaran di Snap.
     */
    public function generateSnapToken(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->expireIfPastDeadline();
        $order->refresh();

        if (in_array($order->payment_status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal'], true)) {
            return back()->with('error', 'Status pembayaran pesanan sudah final.');
        }

        try {
            app(MidtransService::class)->createSnapTransaction($order, true);

            return back()->with('success', 'Kode QRIS Midtrans baru berhasil dibuat. Silakan scan QRIS yang tampil di layar.');
        } catch (Throwable $exception) {
            Log::error('Gagal regenerate Snap token untuk '.$order->order_number.': '.$exception->getMessage());

            return back()->with('error', 'Gagal memuat ulang QRIS Midtrans: '.$exception->getMessage());
        }
    }

    /**
     * Endpoint webhook Midtrans (notifikasi pembayaran server-to-server).
     */
    public function midtransCallback(Request $request): Response
    {
        $payload = $request->all();
        $signatureKey = $request->header('X-Midtrans-Signature') ?? $payload['signature_key'] ?? null;

        // Catat log notifikasi untuk audit trail
        $notificationLog = PaymentNotificationLog::create([
            'midtrans_order_id' => $payload['order_id'] ?? null,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'payment_type' => $payload['payment_type'] ?? null,
            'transaction_status' => $payload['transaction_status'] ?? null,
            'fraud_status' => $payload['fraud_status'] ?? null,
            'gross_amount' => isset($payload['gross_amount']) ? (int) round((float) $payload['gross_amount']) : null,
            'signature_key' => $signatureKey,
            'payload' => $payload,
            'processing_status' => 'received',
        ]);

        try {
            $midtransService = app(MidtransService::class);

            // Verifikasi signature key
            if (! $midtransService->verifyWebhookSignature($payload, (string) $signatureKey)) {
                $notificationLog->update([
                    'processing_status' => 'signature_failed',
                    'error_message' => 'Signature key tidak valid',
                ]);
                Log::warning('Midtrans webhook signature gagal untuk order_id: '.($payload['order_id'] ?? 'unknown'));

                return response('Invalid signature', 400);
            }

            // Cari pembayaran terkait
            $midtransOrderId = $payload['order_id'] ?? '';
            $payment = Payment::query()
                ->where('midtrans_order_id', $midtransOrderId)
                ->with('order')
                ->first();

            if (! $payment && $midtransOrderId !== '') {
                $payment = $this->findPaymentByMidtransOrderId($midtransOrderId);
            }

            if (! $payment || ! $payment->order) {
                $notificationLog->update([
                    'processing_status' => 'payment_not_found',
                    'error_message' => 'Payment record tidak ditemukan untuk order_id: '.$midtransOrderId,
                ]);
                Log::warning('Midtrans webhook: payment tidak ditemukan untuk '.$midtransOrderId);

                return response('Payment not found', 404);
            }

            $incomingGrossAmount = isset($payload['gross_amount']) ? (int) round((float) $payload['gross_amount']) : 0;
            if ($incomingGrossAmount !== (int) $payment->amount) {
                $notificationLog->update([
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'processing_status' => 'amount_mismatch',
                    'error_message' => 'Nominal tidak sesuai: diterima '.$incomingGrossAmount.', seharusnya '.$payment->amount,
                ]);
                Log::warning('Midtrans webhook nominal mismatch untuk '.$midtransOrderId);

                return response('Invalid amount', 400);
            }

            $result = $this->applyMidtransStatus(
                $payment,
                $payload,
                $notificationLog,
                'Midtrans Webhook',
                'payment_webhook'
            );

            if ($result === 'already_processed') {
                return response('Already processed', 200);
            }

            return response('OK', 200);
        } catch (Throwable $exception) {
            Log::error('Midtrans webhook error: '.$exception->getMessage().' | Payload: '.json_encode($payload));
            $notificationLog->update([
                'processing_status' => 'error',
                'error_message' => $exception->getMessage(),
            ]);

            return response('Internal Error', 500);
        }
    }

    /**
     * Memeriksa pembaruan status transaksi langsung ke API Midtrans dan memperbarui database.
     */
    public function checkStatus(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $isAdmin = (bool) $this->authenticatedUser()?->isAdmin();

        // 1. Validasi kepemilikan pesanan (atau admin yang bertugas)
        if ($order->user_id !== Auth::id() && ! $isAdmin) {
            abort(403);
        }

        // 2. Sinkronkan status langsung dengan server API Midtrans
        $syncInfo = $this->syncStatusFromMidtrans($order);
        $order->expireIfPastDeadline();
        $order->refresh();

        $state = $this->resolveResultState($order->payment_status);

        if ($request->expectsJson()) {
            return response()->json([
                'payment_status' => $order->payment_status,
                'order_status' => $order->order_status,
                'state' => $state,
                'sync_info' => $syncInfo,
                'redirect_url' => in_array($order->payment_status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal', 'menunggu_verifikasi'], true)
                    ? route('payments.result', ['order' => $order, 'state' => $state])
                    : null,
            ]);
        }

        if ($isAdmin) {
            $flashType = $order->payment_status === 'lunas' ? 'success' : 'info';

            return redirect()->route('admin.orders.show', $order)
                ->with($flashType, 'Status pembayaran Midtrans terkini untuk '.$order->order_number.': '.$order->paymentStatusLabel().'.');
        }

        if ($order->payment_status === 'belum_dibayar') {
            $message = $syncInfo === 'not_started'
                ? 'QRIS Midtrans belum dibayar. Silakan scan kode QRIS yang tampil di layar melalui mobile banking atau e-wallet.'
                : 'Pembayaran QRIS Midtrans masih menunggu penyelesaian. Jika baru saja membayar, tunggu beberapa detik lalu cek kembali.';

            return redirect()->route('payments.show', $order)->with('info', $message);
        }

        return redirect()->route('payments.result', [
            'order' => $order,
            'state' => $state,
        ]);
    }

    /**
     * Menampilkan tampilan status pembayaran tervalidasi dari database (disinkronkan dengan Midtrans).
     */
    public function result(Order $order, string $state): View|RedirectResponse
    {
        // 1. Validasi kepemilikan pesanan dan parameter state
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if (! in_array($state, ['pending', 'berhasil', 'gagal', 'kedaluwarsa', 'dibatalkan', 'error'], true)) {
            abort(404);
        }

        // 2. Pastikan tampilan status mencerminkan status aktual dari Midtrans / DB
        $order->expireIfPastDeadline();
        $order->refresh();

        if ($order->payment_status === 'belum_dibayar' && $state !== 'error') {
            $this->syncStatusFromMidtrans($order);
            $order->refresh();
        }

        $resolvedState = in_array($order->payment_status, ['belum_dibayar', 'menunggu_verifikasi'], true) && $state === 'error'
            ? 'error'
            : $this->resolveResultState($order->payment_status);

        if ($resolvedState !== $state) {
            return redirect()->route('payments.result', ['order' => $order, 'state' => $resolvedState]);
        }

        $order->load('latestPayment');
        $storeSetting = StoreSetting::current();

        return view('payments.result', compact('order', 'state', 'storeSetting'));
    }

    /**
     * Mencari Payment berdasarkan order_id Midtrans ketika kolom midtrans_order_id belum cocok langsung.
     */
    protected function findPaymentByMidtransOrderId(string $midtransOrderId): ?Payment
    {
        if (preg_match('/^([A-Z]+-\d{8}-\d+)-(\d+)(?:-|$)/i', $midtransOrderId, $matches) === 1) {
            return Payment::query()
                ->where('order_id', (int) $matches[2])
                ->with('order')
                ->first();
        }

        $parts = explode('-', $midtransOrderId);
        if (count($parts) >= 2 && is_numeric(end($parts))) {
            return Payment::query()
                ->where('order_id', (int) end($parts))
                ->with('order')
                ->first();
        }

        return null;
    }

    /**
     * Mengambil status transaksi terkini secara server-to-server dari API Midtrans v2.
     */
    protected function syncStatusFromMidtrans(Order $order): string
    {
        $order->loadMissing('latestPayment');
        $payment = $order->latestPayment;

        if (! $payment || empty($payment->midtrans_order_id) || in_array($order->payment_status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal'], true)) {
            return 'skipped';
        }

        try {
            $payload = app(MidtransService::class)->getTransactionStatus($payment->midtrans_order_id);
        } catch (Throwable $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, '404') || str_contains($message, 'doesn\'t exist') || str_contains($message, 'not found')) {
                return 'not_started';
            }

            Log::warning('Gagal memeriksa status Midtrans untuk '.$order->order_number.': '.$exception->getMessage());

            return 'error';
        }

        if (isset($payload['gross_amount']) && (int) round((float) $payload['gross_amount']) !== (int) $payment->amount) {
            Log::warning('Nominal status Midtrans tidak cocok untuk '.$payment->midtrans_order_id);

            return 'mismatch';
        }

        return $this->applyMidtransStatus(
            $payment,
            $payload,
            null,
            'Sinkronisasi Midtrans',
            'payment_sync'
        );
    }

    /**
     * Menerapkan payload status Midtrans ke tabel Payment & Order secara transaksional & idempoten.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function applyMidtransStatus(
        Payment $payment,
        array $payload,
        ?PaymentNotificationLog $notificationLog,
        string $actorName,
        string $eventType
    ): string {
        $midtransService = app(MidtransService::class);
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        $paymentRecordStatus = $midtransService->mapStatusToPaymentRecordStatus($transactionStatus);
        $orderPaymentStatus = $midtransService->mapStatusToPaymentStatus($transactionStatus);

        if (in_array($transactionStatus, ['capture', 'settlement'], true) && $fraudStatus === 'challenge') {
            $paymentRecordStatus = 'challenge';
            $orderPaymentStatus = 'menunggu_verifikasi';
        }

        // Idempotensi: jangan menimpa status final (kecuali settlement -> refund)
        $finalStatuses = ['settlement', 'failure', 'cancel', 'expire', 'refund'];
        $isSettlementToRefund = $payment->status === 'settlement' && $paymentRecordStatus === 'refund';
        if (in_array($payment->status, $finalStatuses, true) && ! $isSettlementToRefund) {
            if ($notificationLog) {
                $notificationLog->update([
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'processing_status' => 'already_processed',
                ]);
            }

            return 'already_processed';
        }

        $settledNowOrder = null;

        DB::transaction(function () use (
            $payment,
            $orderPaymentStatus,
            $paymentRecordStatus,
            $payload,
            $notificationLog,
            $transactionStatus,
            $fraudStatus,
            $actorName,
            $eventType,
            &$settledNowOrder
        ): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);
            $wasUnpaid = $lockedOrder->payment_status !== 'lunas';

            $lockedPayment->update([
                'status' => $paymentRecordStatus,
                'paid_at' => $paymentRecordStatus === 'settlement'
                    ? ($lockedPayment->paid_at ?? now())
                    : $lockedPayment->paid_at,
                'raw_response' => array_merge($lockedPayment->raw_response ?? [], [$eventType => $payload]),
                'transaction_id' => $payload['transaction_id'] ?? $lockedPayment->transaction_id,
            ]);

            $lockedOrder->update([
                'payment_status' => $orderPaymentStatus,
                'paid_at' => $orderPaymentStatus === 'lunas' && ! $lockedOrder->paid_at ? now() : $lockedOrder->paid_at,
            ]);

            if ($orderPaymentStatus === 'lunas' && ! in_array($lockedOrder->order_status, ['diproses', 'dalam_pengiriman', 'sampai_tujuan', 'sudah_diambil'], true)) {
                $lockedOrder->update(['order_status' => 'diproses']);
            } elseif (in_array($orderPaymentStatus, ['kedaluwarsa', 'dibatalkan'], true) && $lockedOrder->order_status === 'menunggu_pembayaran') {
                $lockedOrder->update(['order_status' => $orderPaymentStatus]);
            }

            $lockedOrder->logs()->create([
                'user_id' => null,
                'actor_name' => $actorName,
                'event_type' => $eventType,
                'title' => 'Notifikasi Midtrans: '.strtoupper($transactionStatus ?: 'STATUS'),
                'description' => 'Payment type: '.($payload['payment_type'] ?? '-').', Transaction ID: '.($payload['transaction_id'] ?? '-').', Fraud status: '.($fraudStatus !== '' ? $fraudStatus : '-'),
            ]);

            if ($notificationLog) {
                $notificationLog->update([
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $lockedOrder->id,
                    'processing_status' => 'processed',
                ]);
            }

            if ($wasUnpaid && $orderPaymentStatus === 'lunas') {
                if ($lockedOrder->user_id) {
                    UserNotification::create([
                        'user_id' => $lockedOrder->user_id,
                        'order_id' => $lockedOrder->id,
                        'audience' => 'customer',
                        'category' => 'pesanan',
                        'channel' => 'dashboard',
                        'title' => 'Pembayaran Midtrans Berhasil',
                        'message' => 'Pembayaran untuk pesanan '.$lockedOrder->order_number.' telah diterima otomatis via Midtrans dan pesanan mulai diproses.',
                        'delivery_status' => 'terkirim',
                        'action_url' => route('orders.show', $lockedOrder->order_number),
                    ]);
                }

                $settledNowOrder = $lockedOrder->fresh();
            }
        });

        if ($settledNowOrder && ! empty($settledNowOrder->customer_email)) {
            try {
                Notification::route('mail', $settledNowOrder->customer_email)->notify(
                    new OrderLifecycleNotification(
                        $settledNowOrder,
                        'Pembayaran Pesanan '.$settledNowOrder->order_number.' Berhasil — Brownies Kelana',
                        'Pembayaran Midtrans Terkonfirmasi',
                        'Terima kasih! Pembayaran untuk pesanan '.$settledNowOrder->order_number.' telah dikonfirmasi otomatis oleh Midtrans dan pesanan mulai diproses.',
                        'Pantau Progres Pesanan',
                        route('orders.show', $settledNowOrder->order_number)
                    )
                );
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim email pelunasan Midtrans '.$settledNowOrder->order_number.': '.$exception->getMessage());
            }
        }

        return 'processed';
    }

    /**
     * Memetakan status pembayaran pesanan pada database menjadi nama state URL hasil pembayaran.
     */
    protected function resolveResultState(string $paymentStatus): string
    {
        return match ($paymentStatus) {
            'lunas' => 'berhasil',
            'kedaluwarsa' => 'kedaluwarsa',
            'dibatalkan' => 'dibatalkan',
            'gagal' => 'gagal',
            default => 'pending',
        };
    }

    /**
     * User autentikasi saat ini (nullable).
     */
    protected function authenticatedUser(): ?User
    {
        return Auth::user();
    }
}
