{{-- Form Upload Bukti Pembayaran QRIS --}}
@php
    $isWaitingVerification = $payment && $payment->status === 'waiting_verification';
    $showRejectionReason = $payment && $payment->rejection_reason;
@endphp

@if($isWaitingVerification)
    <div class="rounded-xl border-2 border-blue-300 bg-blue-50/80 p-4 space-y-3">
        <div class="flex items-center gap-2">
            <svg class="h-5 w-5 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-sm font-bold text-blue-900">Bukti pembayaran sudah diterima &amp; menunggu verifikasi admin.</p>
        </div>
        <p class="text-xs text-blue-800">
            Pengecekan bukti bayar dilakukan secara manual oleh tim kami.
            Mohon bersabar atau silakan hubungi nomor WhatsApp yang tercantum jika butuh konfirmasi segera.
        </p>

        @if($payment->proof_path)
            <div class="flex items-start gap-3">
                <img src="{{ asset($payment->proof_path) }}" alt="Bukti Pembayaran" loading="lazy"
                    class="h-24 w-24 rounded-xl border border-blue-200 bg-white object-cover shrink-0">
                <div class="flex-1 min-w-0 space-y-1">
                    @if($payment->sender_name)
                        <p class="text-xs text-blue-800"><strong>Pengirim:</strong> {{ $payment->sender_name }}</p>
                    @endif
                    @if($payment->customer_payment_note)
                        <p class="text-xs text-blue-800"><strong>Catatan:</strong> {{ $payment->customer_payment_note }}</p>
                    @endif
                    <p class="text-xs text-blue-700">
                        Diunggah: {{ $payment->proof_uploaded_at?->format('d M Y H:i') ?? '-' }} WIB
                    </p>
                </div>
            </div>
        @endif
    </div>
@elseif($showRejectionReason)
    <div class="rounded-xl border-2 border-red-300 bg-red-50/80 p-4 space-y-3">
        <div class="flex items-center gap-2">
            <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <p class="text-sm font-bold text-red-900">Bukti pembayaran terakhir ditolak admin.</p>
        </div>
        <p class="text-xs text-red-800"><strong>Alasan:</strong> {{ $payment->rejection_reason }}</p>
        <p class="text-xs text-red-700">Silakan unggah ulang bukti bayar yang valid di bawah ini.</p>
    </div>
@endif

<form method="POST" action="{{ route('payments.upload-proof', $order) }}" enctype="multipart/form-data" class="space-y-4">
    @csrf

    @if($isWaitingVerification || $showRejectionReason)
        <div class="rounded-xl border border-[#e8dfd3] bg-white p-4">
            <label class="kelana-label text-xs">Unggah Ulang Bukti Bayar (Opsional)</label>
            <input type="file" name="payment_proof" accept="image/*"
                class="kelana-input py-1.5 text-xs"
                {{ !$isWaitingVerification ? 'required' : '' }}>
            @if(!$isWaitingVerification)
                <p class="mt-1 text-[11px] text-red-600">File bukti bayar wajib diunggah.</p>
            @endif
        </div>
    @else
        <div class="rounded-xl border border-[#e8dfd3] bg-white p-4">
            <label class="kelana-label text-xs">Lampirkan Foto/Screenshot Bukti Pembayaran *</label>
            <input type="file" name="payment_proof" accept="image/*" required
                class="kelana-input py-1.5 text-xs">
            <p class="mt-1 text-[11px] text-[#796b62]">Format: JPG, PNG, WEBP · Maks 5MB</p>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="sender_name" class="kelana-label text-xs">Nama Pengirim / Bank / E-Wallet</label>
            <input id="sender_name" name="sender_name" type="text"
                value="{{ old('sender_name', $payment->sender_name ?? '') }}"
                placeholder="Contoh: BCA a.n. Sinta / GoPay / DANA"
                class="kelana-input text-xs">
        </div>
        <div>
            <label for="customer_payment_note" class="kelana-label text-xs">Catatan Pembayaran (Opsional)</label>
            <input id="customer_payment_note" name="customer_payment_note" type="text"
                value="{{ old('customer_payment_note', $payment->customer_payment_note ?? '') }}"
                placeholder="Contoh: Sudah bayar via m-BCA jam 10:30"
                class="kelana-input text-xs">
        </div>
    </div>

    <button type="submit" class="btn-kelana-primary w-full text-xs">
        {{ $isWaitingVerification || $showRejectionReason ? 'Kirim Ulang Bukti Bayar' : 'Kirim Bukti Bayar' }}
    </button>
</form>

<div class="mt-4 rounded-xl border border-[#e8dfd3] bg-[#fdfbf6] p-3.5 text-xs text-[#5e524a]">
    <p class="font-bold text-[#52311a] mb-1">Atau Hubungi Penjual Langsung via WhatsApp:</p>
    <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-100 px-3 py-2 font-bold text-emerald-800 hover:bg-emerald-200 transition">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20.52 3.48A11.914 11.914 0 0012 0C5.373 0 .001 5.373.001 12c0 1.991.485 3.882 1.318 5.584L0 24l6.13-1.618A11.944 11.944 0 0012 24c6.627 0 12-5.373 12-12 0-1.961-.463-3.807-1.291-5.416l2.813-2.814A11.95 11.95 0 0020.52 3.48zM8 12a4 4 0 118 0 4 4 0 01-8 0zm4.239-5.067c-.345.281-.556.565-.856.919l-3.077 3.077a2.003 2.003 0 00.108 2.438l3.077 3.077c.3.354.512.638.919.856.354.3.638.512.856.919.3.354.512.638.919.856.354.3.638.512.856.919.3.354.512.638.919.856.354.3.638.512.856.919.3.354.512.638.919.856l.044.033L24 17.492l-3.148-.963a13.971 13.971 0 00-1.821-2.167c-.265-.337-.458-.612-.856-.919a2.004 2.004 0 00-2.546-.108l-3.077 3.077a2.005 2.005 0 00-.108 2.438l3.077 3.077c.29.337.51.678.92.92.345.281.68.492.92.92.345.281.68.492.92.92.345.281.68.492.92.92l.033.044L17.492 24l-.963-3.148a13.971 13.971 0 00-2.167-1.821c-.337-.265-.678-.458-.92-.92a2.005 2.005 0 00-2.438.108l-3.077-3.077a2.004 2.004 0 00-.108-2.438l-3.077-3.077c-.29-.337-.51-.678-.92-.92-.345-.281-.68-.492-.92-.92-.345-.281-.68-.492-.92-.92-.345-.281-.68-.492-.92-.92l-.033-.044L0 6.508l3.148.963a13.971 13.971 0 001.821 2.167c.265.337.458.612.856.919a2.004 2.004 0 002.546.108l3.077-3.077a2.005 2.005 0 00.108-2.438l-3.077-3.077c-.29-.337-.51-.678-.92-.92-.345-.281-.68-.492-.92-.92-.345-.281-.68-.492-.92-.92-.345-.281-.68-.492-.92-.92-.345-.281-.68-.492-.92-.92l-.044-.033L6.508 0l.963 3.148a13.971 13.971 0 002.167 1.821c.337.265.678.458.92.92a2.005 2.005 0 002.438-.108l3.077-3.077a2.004 2.004 0 00.108-2.438z"/>
        </svg>
        <span>Hubungi Penjual (WhatsApp)</span>
    </a>
</div>