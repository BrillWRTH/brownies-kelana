<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotificationLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    /**
     * Menampilkan halaman pembayaran: Midtrans Snap popup atau QRIS manual + form bukti bayar.
     */
    public function show(Order $order): View|RedirectResponse
    {
        // 1. Pastikan pesanan ini adalah milik pelanggan yang sedang login
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        // 2. Periksa batas waktu pembayaran (tidak mengkedaluwarsakan order yang sudah unggah bukti)
        $order->expireIfPastDeadline();
        $order->refresh();
        $order->load(['items', 'pickupLocation', 'latestPayment']);
        $payment = $order->latestPayment;

        // 3. Arahkan ke halaman hasil bila status pembayaran sudah final
        if ($order->payment_status === 'lunas') {
            return redirect()->route('payments.result', ['order' => $order, 'state' => 'berhasil']);
        }

        if ($order->payment_status === 'kedaluwarsa') {
            return redirect()->route('payments.result', ['order' => $order, 'state' => 'kedaluwarsa']);
        }

        if ($order->payment_status === 'dibatalkan') {
            return redirect()->route('payments.result', ['order' => $order, 'state' => 'dibatalkan']);
        }

        if ($order->payment_status === 'gagal') {
            return redirect()->route('payments.result', ['order' => $order, 'state' => 'gagal']);
        }

        // 4. Jika pesanan menggunakan Midtrans Snap, pastikan ada snap_token (buat ulang jika perlu)
        $isMidtrans = $payment && in_array($payment->gateway, ['midtrans_snap'], true);

        if ($isMidtrans && ! $payment->snap_token) {
            try {
                $midtransService = app(MidtransService::class);
                $midtransService->createSnapTransaction($order);
                $order->refresh();
                $payment = $order->latestPayment;
            } catch (Throwable $exception) {
                Log::warning('Gagal membuat Snap token untuk pesanan '.$order->order_number.': '.$exception->getMessage());
            }
        }

        $storeSetting = StoreSetting::current();
        $qrisImagePath = 'images/kelana/qris-brownies-kelana.jpg';

        $waMessage = "Halo Admin Brownies Kelana, saya ingin mengonfirmasi pembayaran QRIS untuk:\n"
            ."• No. Pesanan: {$order->order_number}\n"
            ."• Nama: {$order->customer_name}\n"
            .'• Total Tagihan: Rp '.number_format($order->total_amount, 0, ',', '.')."\n"
            .'Berikut saya lampirkan bukti pembayarannya. Terima kasih!';
        $sellerWhatsappUrl = $storeSetting->whatsappUrl($waMessage);

        return view('payments.show', compact(
            'order',
            'payment',
            'storeSetting',
            'qrisImagePath',
            'sellerWhatsappUrl',
            'isMidtrans'
        ));
    }

    /**
     * Memproses pembuatan ulang Snap token Midtrans (AJAX).
     */
    public function generateSnapToken(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->load('latestPayment');
        $payment = $order->latestPayment;

        if (! $payment || $payment->gateway !== 'midtrans_snap') {
            return back()->with('error', 'Pesanan ini tidak menggunakan Midtrans Snap.');
        }

        if (in_array($order->payment_status, ['lunas', 'kedaluwarsa', 'dibatalkan', 'gagal'], true)) {
            return back()->with('error', 'Status pembayaran pesanan sudah final.');
        }

        try {
            $midtransService = app(MidtransService::class);
            $midtransService->createSnapTransaction($order);

            return back()->with('success', 'Token pembayaran Midtrans berhasil diperbarui. Silakan klik tombol Bayar.');
        } catch (Throwable $exception) {
            Log::error('Gagal regenerate Snap token untuk '.$order->order_number.': '.$exception->getMessage());

            return back()->with('error', 'Gagal membuat token Midtrans: '.$exception->getMessage());
        }
    }

    /**
     * Menyimpan bukti pembayaran QRIS yang dilampirkan pelanggan (fallback manual).
     */
    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        // 1. Validasi kepemilikan pesanan
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->expireIfPastDeadline();
        $order->refresh();

        if ($order->payment_status === 'lunas') {
            return redirect()->route('payments.result', ['order' => $order, 'state' => 'berhasil']);
        }

        if (in_array($order->order_status, ['dibatalkan', 'kedaluwarsa'], true)) {
            return redirect()->route('orders.show', $order->order_number)
                ->with('error', 'Pesanan ini sudah ditutup ('.$order->orderStatusLabel().') dan tidak dapat menerima bukti pembayaran.');
        }

        // 2. Validasi file gambar bukti pembayaran dan keterangan opsional
        $validated = $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'customer_payment_note' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_proof.required' => 'Lampirkan foto atau tangkapan layar bukti pembayaran QRIS terlebih dahulu.',
            'payment_proof.image' => 'File bukti bayar harus berupa gambar (JPG, PNG, atau WEBP).',
            'payment_proof.mimes' => 'Format gambar bukti bayar yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran file bukti bayar maksimal 5MB.',
        ]);

        // 3. Simpan bukti pembayaran di storage publik dan perbarui status menjadi menunggu verifikasi admin
        DB::transaction(function () use ($request, $order, $validated): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $lockedOrder->latestPayment;

            if (! $payment) {
                $payment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'gateway' => 'qris_manual',
                    'payment_method' => 'qris',
                    'channel_label' => 'QRIS Brownies Kelana',
                    'qris_url' => 'images/kelana/qris-brownies-kelana.jpg',
                    'amount' => $lockedOrder->total_amount,
                    'status' => 'pending',
                    'expires_at' => $lockedOrder->payment_deadline_at,
                ]);
            }

            // Hapus file bukti lama jika pelanggan mengunggah ulang
            if ($payment->proof_path && str_starts_with($payment->proof_path, 'storage/')) {
                Storage::disk('public')->delete(substr($payment->proof_path, 8));
            }

            $proofFile = $request->file('payment_proof');
            if (! $proofFile instanceof UploadedFile) {
                abort(422, 'File bukti pembayaran tidak valid.');
            }

            $storedPath = $proofFile->store('payment-proofs', 'public');
            $proofPath = 'storage/'.$storedPath;

            $senderName = trim((string) ($validated['sender_name'] ?? '')) ?: null;
            $paymentNote = trim((string) ($validated['customer_payment_note'] ?? '')) ?: null;

            $payment->update([
                'gateway' => 'qris_manual',
                'payment_method' => 'qris',
                'channel_label' => 'QRIS Brownies Kelana',
                'qris_url' => 'images/kelana/qris-brownies-kelana.jpg',
                'proof_path' => $proofPath,
                'proof_uploaded_at' => now(),
                'sender_name' => $senderName,
                'customer_payment_note' => $paymentNote,
                'status' => 'waiting_verification',
                'rejection_reason' => null,
            ]);

            $lockedOrder->update([
                'payment_status' => 'menunggu_verifikasi',
            ]);

            $descParts = ['Pelanggan melampirkan bukti pembayaran QRIS untuk diverifikasi admin.'];
            if ($senderName) {
                $descParts[] = 'Pengirim: '.$senderName.'.';
            }
            if ($paymentNote) {
                $descParts[] = 'Catatan: '.$paymentNote;
            }

            $lockedOrder->logs()->create([
                'user_id' => Auth::id(),
                'actor_name' => $this->authenticatedUser()?->name ?? $lockedOrder->customer_name,
                'event_type' => 'payment_proof_uploaded',
                'title' => 'Bukti Pembayaran QRIS Diunggah',
                'description' => implode(' ', $descParts),
            ]);

            UserNotification::create([
                'user_id' => null,
                'order_id' => $lockedOrder->id,
                'audience' => 'admin',
                'category' => 'pesanan',
                'channel' => 'dashboard',
                'title' => 'Bukti Bayar QRIS Perlu Verifikasi',
                'message' => $lockedOrder->order_number.' · '.$lockedOrder->customer_name.' mengunggah bukti bayar QRIS Rp '.number_format($lockedOrder->total_amount, 0, ',', '.').'. Silakan cek & verifikasi manual.',
                'delivery_status' => 'terkirim',
                'action_url' => route('admin.orders.show', $lockedOrder),
            ]);
        });

        return redirect()->route('payments.show', $order)
            ->with('success', 'Bukti pembayaran QRIS berhasil dilampirkan! Pengecekan bukti bayar dilakukan secara manual oleh tim kami, mohon bersabar atau silakan hubungi nomor WhatsApp yang tercantum jika butuh konfirmasi segera.');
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

            if (! $payment) {
                // Coba cari by order_number prefix (format: ORDER_NUMBER-ORDER_ID)
                $orderId = explode('-', $midtransOrderId);
                if (count($orderId) >= 2 && is_numeric(end($orderId))) {
                    $payment = Payment::query()
                        ->where('order_id', (int) end($orderId))
                        ->with('order')
                        ->first();
                }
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

            $transactionStatus = $payload['transaction_status'] ?? '';
            $fraudStatus = $payload['fraud_status'] ?? '';

            // Map status Midtrans ke status internal
            $paymentRecordStatus = $midtransService->mapStatusToPaymentRecordStatus($transactionStatus);
            $orderPaymentStatus = $midtransService->mapStatusToPaymentStatus($transactionStatus);

            // Handle fraud status khusus (challenge)
            if (in_array($transactionStatus, ['capture', 'settlement'], true) && $fraudStatus === 'challenge') {
                $paymentRecordStatus = 'challenge';
                $orderPaymentStatus = 'menunggu_verifikasi';
            }

            // Idempotensi: jangan pernah menimpa status final (kecuali settlement -> refund)
            $finalStatuses = ['settlement', 'failure', 'cancel', 'expire', 'refund'];
            $isSettlementToRefund = $payment->status === 'settlement' && $paymentRecordStatus === 'refund';
            if (in_array($payment->status, $finalStatuses, true) && ! $isSettlementToRefund) {
                $notificationLog->update([
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'processing_status' => 'already_processed',
                ]);

                return response('Already processed', 200);
            }

            DB::transaction(function () use ($payment, $orderPaymentStatus, $paymentRecordStatus, $payload, $notificationLog, $transactionStatus, $fraudStatus): void {
                $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);

                // Update payment record
                $lockedPayment->update([
                    'status' => $paymentRecordStatus,
                    'paid_at' => $paymentRecordStatus === 'settlement'
                        ? ($lockedPayment->paid_at ?? now())
                        : $lockedPayment->paid_at,
                    'raw_response' => array_merge($lockedPayment->raw_response ?? [], ['midtrans_webhook' => $payload]),
                    'transaction_id' => $payload['transaction_id'] ?? $lockedPayment->transaction_id,
                ]);

                // Update order status
                $lockedOrder->update([
                    'payment_status' => $orderPaymentStatus,
                    'paid_at' => in_array($orderPaymentStatus, ['lunas'], true) && ! $lockedOrder->paid_at ? now() : $lockedOrder->paid_at,
                ]);

                // Update order_status jika lunas
                if ($orderPaymentStatus === 'lunas' && ! in_array($lockedOrder->order_status, ['diproses', 'dalam_pengiriman', 'sampai_tujuan', 'sudah_diambil'], true)) {
                    $lockedOrder->update(['order_status' => 'diproses']);
                }

                // Log audit
                $lockedOrder->logs()->create([
                    'user_id' => null,
                    'actor_name' => 'Midtrans Webhook',
                    'event_type' => 'payment_webhook',
                    'title' => 'Notifikasi Midtrans: '.strtoupper($transactionStatus),
                    'description' => 'Payment type: '.($payload['payment_type'] ?? '-').', Transaction ID: '.($payload['transaction_id'] ?? '-').', Fraud status: '.($fraudStatus ?? '-'),
                ]);

                $notificationLog->update([
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $lockedOrder->id,
                    'processing_status' => 'processed',
                ]);
            });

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
     * Memeriksa pembaruan status verifikasi pembayaran di database.
     */
    public function checkStatus(Order $order): RedirectResponse
    {
        // 1. Validasi kepemilikan pesanan
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        // 2. Periksa tenggat dan muat ulang status terbaru yang diverifikasi admin
        $order->expireIfPastDeadline();
        $order->refresh();

        $state = $this->resolveResultState($order->payment_status);

        if ($order->payment_status === 'menunggu_verifikasi') {
            return redirect()->route('payments.show', $order)
                ->with('info', 'Bukti pembayaranmu sudah diterima. Pengecekan bukti bayar dilakukan secara manual oleh tim kami, mohon bersabar atau silakan hubungi nomor WhatsApp yang tercantum.');
        }

        if ($order->payment_status === 'belum_dibayar') {
            return redirect()->route('payments.show', $order)
                ->with('error', 'Pembayaran belum terverifikasi. Silakan scan QRIS dan lampirkan bukti bayar atau hubungi penjual via WhatsApp.');
        }

        return redirect()->route('payments.result', ['order' => $order, 'state' => $state]);
    }

    /**
     * Menampilkan tampilan status pembayaran tervalidasi dari database.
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

        // 2. Pastikan tampilan status selalu mencerminkan kebenaran status pada database
        $order->expireIfPastDeadline();
        $order->refresh();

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
     * Endpoint legacy webhook (tidak lagi digunakan karena verifikasi pembayaran QRIS dilakukan manual oleh admin).
     */
    public function callback(Request $request): Response
    {
        return response('Manual QRIS verification mode active', 200);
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
