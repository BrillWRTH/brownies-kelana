@extends('layouts.app')

@section('title', 'Pembayaran Pesanan '.$order->order_number.' — Brownies Kelana')

@section('content')
    @php
        $isWaitingVerification = $order->payment_status === 'menunggu_verifikasi';
        $isMidtransOrder = $payment && in_array($payment->gateway, ['midtrans_snap'], true);
        $hasSnapToken = $isMidtransOrder && $payment->snap_token;
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Breadcrumb Navigasi Halaman Pembayaran --}}
        @include('partials.breadcrumb', ['items' => ['Dashboard' => route('dashboard'), 'Pembayaran' => null, $order->order_number => null]])

        {{-- Info Metode Pembayaran --}}
        @if($isMidtransOrder)
            <div class="mb-6 rounded-2xl border border-emerald-300 bg-emerald-50 p-4 sm:p-5 text-emerald-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white font-bold text-sm">⚡</span>
                    <div class="flex-1 text-xs">
                        <p class="font-bold text-sm text-emerald-950">Pembayaran via Midtrans Snap (Otomatis)</p>
                        <p class="mt-1 leading-relaxed text-emerald-900">
                            Pesanan ini menggunakan <strong>Midtrans Snap</strong> yang mendukung Transfer Bank (VA), e-Wallet (GoPay, ShopeePay, DANA, OVO), Kartu Kredit, Alfamart/Indomaret, dan QRIS.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2.5">
                            <button type="button" id="midtrans-pay-btn" data-token="{{ $payment->snap_token ?? '' }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-800 transition {{ ! $hasSnapToken ? 'opacity-50 cursor-not-allowed' : '' }}"
                                {{ ! $hasSnapToken ? 'disabled' : '' }}>
                                <span>Bayar Sekarang via Midtrans</span>
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                            </button>
                            @if(! $hasSnapToken)
                                <form method="POST" action="{{ route('payments.generate-snap-token', $order) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-600/40 bg-white px-3 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100/50 transition">
                                        <span>Buat Ulang Token Bayar</span>
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('dashboard') }}#riwayat-pesanan"
                                class="inline-flex items-center gap-1 rounded-lg border border-emerald-600/40 bg-white px-3 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100/50 transition">
                                <span>Cek di Dashboard Saya</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Kejelasan Pengecekan Manual & WhatsApp Sesuai Permintaan --}}
            <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 sm:p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-500 text-white font-bold text-sm">!</span>
                    <div class="flex-1 text-xs">
                        <p class="font-bold text-sm text-amber-950">Pengecekan Pembayaran Dilakukan Secara Manual</p>
                        <p class="mt-1 leading-relaxed text-amber-900">
                            Pengecekan bukti pembayaran dilakukan secara manual oleh tim Brownies Kelana. <strong>Mohon bersabar</strong>, atau silakan hubungi nomor WhatsApp yang tercantum jika membutuhkan konfirmasi segera.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2.5">
                            <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-800 transition">
                                <span>Hubungi WhatsApp Penjual ({{ $storeSetting->whatsapp_number }})</span> &rarr;
                            </a>
                            <a href="{{ route('dashboard') }}#riwayat-pesanan"
                                class="inline-flex items-center gap-1 rounded-lg border border-amber-600/40 bg-white px-3 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100/50 transition">
                                <span>Cek di Dashboard Saya</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('orders.show', $order->order_number) }}" aria-label="Kembali ke Detail Pesanan"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white text-[#593822] transition hover:bg-[#f7ebd5]">
                    &larr;
                </a>
                <div>
                    <h1 class="font-serif text-2xl font-bold text-[#593822] sm:text-3xl">
                        @if($isMidtransOrder)
                            Pembayaran Midtrans Snap
                        @else
                            Pembayaran QRIS
                        @endif
                    </h1>
                    <p class="text-xs text-[#6f5a4a]">
                        @if($isMidtransOrder)
                            Pilih metode pembayaran favoritmu: VA Bank, e-Wallet, Kartu Kredit, Minimarket, atau QRIS.
                        @else
                            Scan QRIS Brownies Kelana, lampirkan bukti bayar, lalu tunggu verifikasi admin.
                        @endif
                    </p>
                </div>
            </div>

            @if($isWaitingVerification)
                <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-2 text-right">
                    <p class="text-[10px] font-bold text-blue-800 uppercase">Status Pembayaran</p>
                    <p class="text-sm font-bold text-blue-900">Menunggu Verifikasi Admin</p>
                </div>
            @else
                <div class="rounded-2xl border border-[#8f6743]/60 bg-[#f7ebd5] px-4 py-2 text-right">
                    <p class="text-[10px] font-bold text-[#593822] uppercase">Sisa Waktu Pembayaran</p>
                    <p id="payment-countdown" data-deadline="{{ $order->payment_deadline_at?->timestamp ?? 0 }}"
                        class="text-lg font-bold tabular-nums text-[#593822]">
                        Memuat waktu...
                    </p>
                </div>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kolom Kiri: Navigasi Breadcrumb Kartu --}}
            <div class="space-y-4 lg:col-span-7">

                {{-- Notifikasi Bukti Ditolak oleh Admin --}}
                @if($payment?->rejection_reason)
                    <div class="rounded-2xl border border-red-300 bg-red-50 p-4 text-xs text-red-900">
                        <p class="font-bold">Bukti pembayaran sebelumnya ditolak oleh Admin</p>
                        <p class="mt-1">Alasan: <strong>{{ $payment->rejection_reason }}</strong></p>
                        <p class="mt-1 text-[11px] text-red-700">Silakan unggah ulang bukti pembayaran yang jelas dan sesuai nominal tagihan, atau hubungi penjual via WhatsApp.</p>
                    </div>
                @endif

                {{-- Notifikasi Bukti Sudah Diunggah --}}
                @if($isWaitingVerification)
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-xs text-blue-900">
                        <p class="font-bold">&#10003; Bukti pembayaran kamu sudah diterima!</p>
                        <p class="mt-1 leading-relaxed text-blue-800">
                            Admin Brownies Kelana sedang memeriksa mutasi masuk dan akan memverifikasi pesananmu secara manual. Kamu juga bisa klik <strong>Hubungi Penjual via WhatsApp</strong> untuk mempercepat konfirmasi.
                        </p>
                    </div>
                @endif

                {{-- Midtrans Snap Panel --}}
                @if($isMidtransOrder)
                    <div data-card-panel="midtrans" class="kelana-card p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efe2ce] pb-4">
                            <div>
                                <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-[11px] font-bold text-emerald-800">
                                    Midtrans Snap (Multi Payment)
                                </span>
                                <h2 class="mt-2 font-serif text-xl font-bold text-[#2f2118]">BROWNIES KELANA</h2>
                                <p class="mt-0.5 text-xs text-[#6f5a4a]">
                                    Pesanan {{ $order->order_number }} · Total: <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                                </p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $isWaitingVerification ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                        </div>

                        {{-- Metode Pembayaran Tersedia --}}
                        <div class="mt-5 rounded-2xl border border-[#efe2ce] bg-[#fcf3e3] p-4">
                            <p class="text-xs font-semibold text-[#6f5a4a]">Metode Pembayaran yang Tersedia</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[10px] font-bold text-[#593822] border border-[#d9c8b4]">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/><path fill="none" d="M0 0h24v24H0z"/></svg>
                                    Bank Transfer (VA)
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[10px] font-bold text-[#593822] border border-[#d9c8b4]">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/><path fill="none" d="M0 0h24v24H0z"/></svg>
                                    e-Wallet (GoPay, ShopeePay, DANA, OVO, LinkAja)
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[10px] font-bold text-[#593822] border border-[#d9c8b4]">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/><path fill="none" d="M0 0h24v24H0z"/></svg>
                                    Kartu Kredit/Debit
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[10px] font-bold text-[#593822] border border-[#d9c8b4]">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/><path fill="none" d="M0 0h24v24H0z"/></svg>
                                    Minimarket (Alfamart, Indomaret)
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[10px] font-bold text-[#593822] border border-[#d9c8b4]">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/><path fill="none" d="M0 0h24v24H0z"/></svg>
                                    QRIS
                                </span>
                            </div>
                        </div>

                        {{-- Tombol Bayar Utama --}}
                        <div class="mt-5 flex flex-col items-center rounded-2xl border border-[#d9c8b4] bg-[#fdfbf6] p-5 text-center">
                            <div class="w-full max-w-md">
                                <div class="mb-4 text-xs text-[#796b62]">
                                    Klik tombol di bawah untuk membuka popup pembayaran Midtrans aman.
                                </div>
                                <button type="button" id="midtrans-pay-btn-large" data-token="{{ $payment->snap_token ?? '' }}"
                                    class="w-full btn-kelana-primary inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3.5 text-sm font-bold shadow-xs {{ ! $hasSnapToken ? 'opacity-50 cursor-not-allowed' : '' }}"
                                    {{ ! $hasSnapToken ? 'disabled' : '' }}>
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                    </svg>
                                    <span>{{ $hasSnapToken ? 'Bayar Sekarang via Midtrans' : 'Token belum siap — klik "Buat Ulang Token Bayar"' }}</span>
                                </button>
                            </div>

                            @if(! $hasSnapToken)
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                    <form method="POST" action="{{ route('payments.generate-snap-token', $order) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="btn-kelana-outline inline-flex items-center gap-1.5 rounded-xl px-5 py-2.5 text-xs font-bold">
                                            Buat Ulang Token Bayar
                                        </button>
                                    </form>
                                </div>
                            @endif

                            @if($order->payment_deadline_at && ! $isWaitingVerification)
                                <p class="mt-3 text-[11px] text-[#796b62]">
                                    Batas akhir pembayaran: <strong>{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</strong>.
                                </p>
                            @endif
                        </div>

                        {{-- Fallback QRIS Manual --}}
                        <div class="mt-5 rounded-2xl border border-dashed border-[#d9c8b4] bg-[#fdfbf6]/50 p-4 text-center">
                            <p class="text-xs font-semibold text-[#796b62]">Atau gunakan QRIS Manual Brownies Kelana (verifikasi admin)</p>
                            <div class="mt-3 flex flex-wrap items-center justify-center gap-3">
                                <button type="button" onclick="switchCardBreadcrumb('qris_manual')"
                                    class="btn-kelana-outline text-xs">
                                    Lihat QRIS Manual &rarr;
                                </button>
                                <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                                    class="btn-kelana-success text-xs">
                                    Hubungi Penjual (WhatsApp)
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Kartu QRIS Manual (Fallback) --}}
                    <div data-card-panel="qris_manual" class="kelana-card hidden p-6" id="qris-manual-fallback">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efe2ce] pb-4">
                            <div>
                                <span class="rounded-full bg-[#e8decb] px-3 py-0.5 text-[11px] font-bold text-[#593822]">
                                    QRIS Resmi Brownies Kelana (Manual)
                                </span>
                                <h2 class="mt-2 font-serif text-xl font-bold text-[#2f2118]">BROWNIES KELANA</h2>
                                <p class="mt-0.5 text-xs text-[#6f5a4a]">
                                    NMID: <strong class="font-mono text-[#593822]">ID1025429266147</strong> &middot; Pesanan {{ $order->order_number }}
                                </p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold bg-amber-100 text-amber-800">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                        </div>

                        <div class="mt-5 flex flex-col items-center rounded-2xl border border-[#d9c8b4] bg-[#fdfbf6] p-5 text-center">
                            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-[#e8decb] bg-white shadow-sm">
                                <img src="{{ asset($qrisImagePath) }}"
                                    alt="QRIS Resmi Brownies Kelana NMID ID1025429266147"
                                    class="h-auto w-full object-contain">
                            </div>

                            <p class="mt-3 text-xs font-semibold text-[#593822]">
                                Menerima pembayaran QRIS dari semua bank &amp; e-wallet (BCA, Mandiri, BRI, BNI, GoPay, OVO, DANA, ShopeePay, LinkAja)
                            </p>

                            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                <a href="{{ asset($qrisImagePath) }}" download="QRIS-Brownies-Kelana-{{ $order->order_number }}.jpg"
                                    class="btn-kelana-outline text-xs">
                                    Unduh Gambar QRIS
                                </a>
                                <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                                    class="btn-kelana-success text-xs">
                                    <span>Hubungi Penjual (WhatsApp)</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                    </svg>
                                </a>
                            </div>

                            @if(! $isWaitingVerification && $order->payment_deadline_at)
                                <p class="mt-3 text-[11px] text-[#796b62]">
                                    Batas akhir pembayaran: <strong>{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</strong>.
                                </p>
                            @endif
                        </div>

                        {{-- Form Upload Bukti --}}
                        @include('payments.partials.proof-upload', ['order' => $order, 'payment' => $payment, 'sellerWhatsappUrl' => $sellerWhatsappUrl])

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#efe2ce] pt-4">
                            <button type="button" onclick="switchCardBreadcrumb('midtrans')"
                                class="btn-kelana-primary inline-flex items-center gap-1.5 rounded-xl px-5 py-2.5 text-xs font-bold shadow-xs">
                                &larr; <span>Kembali ke Midtrans Snap</span>
                            </button>
                        </div>
                    </div>
                @else
                    {{-- QRIS Manual Only (Legacy) --}}
                    {{-- Navigasi Breadcrumb Langkah Pembayaran --}}
                    <nav data-card-breadcrumbs data-default-tab="{{ $isWaitingVerification || $payment?->proof_path ? 'proof' : 'qris' }}"
                        class="flex flex-wrap items-center justify-start gap-1.5 rounded-2xl border border-[#d9c8b4] bg-white/95 p-2 shadow-xs sm:justify-between">
                        <button type="button" data-card-tab="qris"
                            class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                            <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">1</span>
                            <span>Scan QRIS</span>
                        </button>

                        <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>

                        <button type="button" data-card-tab="proof"
                            class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                            <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">2</span>
                            <span>Lampirkan Bukti</span>
                            @if($payment?->proof_path)
                                <span class="h-2 w-2 rounded-full bg-emerald-500" title="Sudah dilampirkan"></span>
                            @endif
                        </button>

                        <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>

                        <button type="button" data-card-tab="guide"
                            class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                            <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">3</span>
                            <span>Panduan Bayar</span>
                        </button>
                    </nav>

                    {{-- Kartu 1: Scan QRIS Brownies Kelana --}}
                    <div data-card-panel="qris" class="kelana-card p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#efe2ce] pb-4">
                            <div>
                                <span class="rounded-full bg-[#e8decb] px-3 py-0.5 text-[11px] font-bold text-[#593822]">
                                    QRIS Resmi Brownies Kelana
                                </span>
                                <h2 class="mt-2 font-serif text-xl font-bold text-[#2f2118]">BROWNIES KELANA</h2>
                                <p class="mt-0.5 text-xs text-[#6f5a4a]">
                                    NMID: <strong class="font-mono text-[#593822]">ID1025429266147</strong> &middot; Pesanan {{ $order->order_number }}
                                </p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $isWaitingVerification ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $order->paymentStatusLabel() }}
                            </span>
                        </div>

                        {{-- Nominal Tagihan & Tombol Salin --}}
                        <div class="mt-5 rounded-2xl border border-[#efe2ce] bg-[#fcf3e3] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-[#6f5a4a]">Total Nominal yang Harus Dibayar</p>
                                    <p class="mt-0.5 text-2xl font-bold tabular-nums text-[#593822] sm:text-3xl">
                                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                    </p>
                                </div>
                                <button type="button" id="copy-amount-btn" data-amount="{{ (int) $order->total_amount }}"
                                    class="rounded-xl border border-[#8f6743] bg-white px-4 py-2 text-xs font-bold text-[#593822] transition hover:bg-[#f7ebd5]">
                                    Salin Nominal
                                </button>
                            </div>
                            <p class="mt-2 text-[11px] text-[#796b62]">
                                Pastikan nominal yang dibayarkan <strong>sama persis</strong> hingga digit terakhir agar verifikasi lebih cepat.
                            </p>
                        </div>

                        {{-- Gambar QRIS Brownies Kelana --}}
                        <div class="mt-5 flex flex-col items-center rounded-2xl border border-[#d9c8b4] bg-[#fdfbf6] p-5 text-center">
                            <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-[#e8decb] bg-white shadow-sm">
                                <img src="{{ asset($qrisImagePath) }}"
                                    alt="QRIS Resmi Brownies Kelana NMID ID1025429266147"
                                    class="h-auto w-full object-contain">
                            </div>

                            <p class="mt-3 text-xs font-semibold text-[#593822]">
                                Menerima pembayaran QRIS dari semua bank &amp; e-wallet (BCA, Mandiri, BRI, BNI, GoPay, OVO, DANA, ShopeePay, LinkAja)
                            </p>

                            <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
                                <a href="{{ asset($qrisImagePath) }}" download="QRIS-Brownies-Kelana-{{ $order->order_number }}.jpg"
                                    class="btn-kelana-outline text-xs">
                                    Unduh Gambar QRIS
                                </a>
                                <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                                    class="btn-kelana-success text-xs">
                                    <span>Hubungi Penjual (WhatsApp)</span>
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                    </svg>
                                </a>
                            </div>

                            @if(! $isWaitingVerification && $order->payment_deadline_at)
                                <p class="mt-3 text-[11px] text-[#796b62]">
                                    Batas akhir pembayaran: <strong>{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</strong>.
                                </p>
                            @endif
                        </div>

                        {{-- Navigasi Langkah Bawah --}}
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#efe2ce] pt-4">
                            <span class="text-xs text-[#796b62]">Langkah 1 dari 3: Selesaikan pembayaran</span>
                            <button type="button" onclick="switchCardBreadcrumb('proof')"
                                class="btn-kelana-primary inline-flex items-center gap-1.5 rounded-xl px-5 py-2.5 text-xs font-bold shadow-xs">
                                <span>Sudah Bayar? Unggah Bukti Bayar</span> &rarr;
                            </button>
                        </div>
                    </div>

                    {{-- Kartu 2: Lampirkan Bukti Bayar --}}
                    <div data-card-panel="proof" class="kelana-card hidden" id="bukti-bayar">
                        @include('payments.partials.proof-upload', ['order' => $order, 'payment' => $payment, 'sellerWhatsappUrl' => $sellerWhatsappUrl])
                    </div>

                    {{-- Kartu 3: Panduan Singkat Pembayaran QRIS --}}
                    <div data-card-panel="guide" class="kelana-card hidden">
                        <div class="kelana-card-header">Cara Bayar &amp; Konfirmasi QRIS</div>
                        <div class="space-y-3 p-6 text-xs leading-relaxed text-[#5e4d3e]">
                            <ol class="list-decimal space-y-1.5 pl-4">
                                <li>Buka aplikasi mobile banking atau e-wallet pilihanmu (BCA Mobile, Livin' by Mandiri, BRImo, BNI, GoPay, OVO, DANA, ShopeePay, dll.).</li>
                                <li>Scan gambar <strong>QRIS BROWNIES KELANA (NMID: ID1025429266147)</strong> di atas atau pilih dari galeri setelah mengunduh gambar QRIS.</li>
                                <li>Masukkan nominal pembayaran tepat sebesar <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> dan selesaikan transaksi.</li>
                                <li>Screenshot bukti transaksi berhasil, lalu unggah pada form <strong>Lampirkan Bukti Pembayaran</strong> di atas (atau klik <strong>Hubungi Penjual via WhatsApp</strong>).</li>
                                <li>Admin Brownies Kelana akan memverifikasi pembayaran secara manual, lalu status pesananmu berubah menjadi <strong>Lunas &amp; Diproses</strong>.</li>
                            </ol>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#efe2ce] pt-4">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <form method="POST" action="{{ route('payments.check-status', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn-kelana-outline text-xs">
                                            Cek Status Verifikasi
                                        </button>
                                    </form>
                                    <button type="button" onclick="switchCardBreadcrumb('proof')"
                                        class="btn-kelana-primary text-xs">
                                        Ke Upload Bukti &rarr;
                                    </button>
                                </div>
                                <a href="{{ route('orders.show', $order->order_number) }}" class="text-xs font-semibold text-[#6f5a4a] hover:text-[#593822] hover:underline">
                                    Kembali ke Detail Pesanan
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Ringkasan Pemesanan, Detail Pesanan & Hubungi Penjual --}}
            <div class="space-y-5 lg:col-span-5">
                <div class="kelana-card">
                    <div class="kelana-card-header">Ringkasan Pemesanan</div>
                    <div class="p-6">
                        <div class="space-y-2.5 border-b border-[#efe2ce] pb-4 text-xs">
                            @foreach($order->items as $item)
                                <div class="flex justify-between gap-2">
                                    <div>
                                        <p class="font-bold text-[#2f2118]">{{ $item->quantity }}&times; {{ $item->product_name }}</p>
                                        <p class="text-[11px] text-[#796b62]">{{ $item->variant_name ?? 'Reguler' }}</p>
                                    </div>
                                    <span class="font-bold text-[#593822]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 space-y-2 text-xs text-[#5e4d3e]">
                            <div class="flex justify-between">
                                <span>Subtotal &middot; {{ $order->items->sum('quantity') }} item</span>
                                <span class="font-semibold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>{{ $order->delivery_type === 'pickup' ? 'Ambil Sendiri' : 'Ongkos Kirim' }}</span>
                                <span class="font-semibold">Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between border-t border-[#efe2ce] pt-3 text-base font-bold text-[#593822]">
                                <span>Total Bayar</span>
                                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kartu Hubungi Penjual Langsung --}}
                <div class="kelana-card border-emerald-200 bg-emerald-50/40 p-5 text-xs">
                    <h3 class="font-serif text-base font-bold text-emerald-900">Hubungi Penjual</h3>
                    <p class="mt-1 leading-relaxed text-emerald-800">
                        Butuh konfirmasi cepat setelah transfer atau ingin bertanya soal pesanan <strong>{{ $order->order_number }}</strong>? Chat langsung ke WhatsApp resmi Brownies Kelana.
                    </p>
                    <p class="mt-2 text-[11px] font-semibold text-emerald-900">
                        WhatsApp Penjual: {{ $storeSetting->whatsapp_number }}
                    </p>
                    <a href="{{ $sellerWhatsappUrl }}" target="_blank" rel="noopener"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-800">
                        <span>Chat Penjual via WhatsApp</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </a>
                </div>

                <div class="kelana-card p-6 text-xs">
                    <h3 class="font-serif text-base font-semibold text-[#2f2118]">Detail Pesanan</h3>
                    <dl class="mt-4 space-y-2.5">
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Nomor pesanan</dt>
                            <dd class="font-bold text-[#593822]">{{ $order->order_number }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Akun</dt>
                            <dd class="font-semibold text-[#593822]">{{ $order->customer_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Penerima</dt>
                            <dd class="font-semibold text-[#593822]">{{ $order->recipient_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Metode bayar</dt>
                            <dd class="font-bold text-[#593822]">
                                @if($isMidtransOrder)
                                    Midtrans Snap (VA, e-Wallet, Kartu, Minimarket, QRIS)
                                @else
                                    QRIS Brownies Kelana
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-[#796b62]">Dibuat</dt>
                            <dd class="text-right font-semibold text-[#593822]">{{ $order->created_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</dd>
                        </div>
                        @if($order->payment_deadline_at)
                            <div class="flex justify-between gap-3">
                                <dt class="text-[#796b62]">Batas bayar</dt>
                                <dd class="text-right font-semibold text-[#593822]">{{ $order->payment_deadline_at->locale('id')->isoFormat('D MMMM YYYY · HH.mm') }} WIB</dd>
                            </div>
                        @endif
                    </dl>
                    <p class="mt-4 border-t border-[#efe2ce] pt-3 text-[11px] text-[#796b62]">
                        Jadwal {{ $order->delivery_type === 'pickup' ? 'ambil' : 'kirim' }}:
                        {{ $order->scheduled_date?->locale('id')->isoFormat('D MMMM YYYY') }} &middot; {{ $order->scheduled_time_slot }}
                    </p>
                </div>

                <div class="rounded-2xl bg-[#f7ebd5] px-4 py-3 text-xs text-[#593822]">
                    &#9432; Pre-order H-{{ $storeSetting->preorder_min_days }} &middot; {{ $order->delivery_type === 'pickup' ? 'Pickup · '.$order->pickupLocation?->name : 'Pengiriman oleh kurir resmi Kelana.' }}
                </div>

                <a href="{{ route('orders.show', $order->order_number) }}"
                    class="btn-kelana-outline w-full rounded-xl text-xs">
                    Lihat Detail Pesanan
                </a>
            </div>
        </div>

        <div class="mt-10">
            @include('partials.customer-help-banner')
        </div>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                @if($isMidtransOrder)
                    // 1. Midtrans Snap Integration (hanya untuk pesanan Midtrans)
                    const isProduction = {{ config('services.midtrans.is_production', false) ? 'true' : 'false' }};
                    if (!window.snap && !document.querySelector('script[data-midtrans-snap]')) {
                        const script = document.createElement('script');
                        script.src = isProduction
                            ? 'https://app.midtrans.com/snap/snap.js'
                            : 'https://app.sandbox.midtrans.com/snap/snap.js';
                        script.setAttribute('data-client-key', '{{ config('services.midtrans.client_key') }}');
                        script.setAttribute('data-midtrans-snap', 'true');
                        script.async = true;
                        document.head.appendChild(script);
                    }

                    document.querySelectorAll('[id^="midtrans-pay-btn"]').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const token = btn.dataset.token;
                            if (!token) {
                                window.Toast?.fire({ icon: 'error', title: 'Token pembayaran belum tersedia. Klik "Buat Ulang Token Bayar" terlebih dahulu.' });
                                return;
                            }
                            if (typeof window.snap === 'undefined') {
                                window.Toast?.fire({ icon: 'error', title: 'Snap.js belum dimuat. Silakan tunggu sebentar lalu coba lagi.' });
                                return;
                            }
                            window.snap.pay(token, {
                                onSuccess: () => {
                                    window.Toast?.fire({ icon: 'success', title: 'Pembayaran berhasil! Memeriksa status...' });
                                    setTimeout(() => window.location.reload(), 2000);
                                },
                                onPending: () => {
                                    window.Toast?.fire({ icon: 'info', title: 'Pembayaran tertunda. Silakan cek status beberapa saat lagi.' });
                                },
                                onError: (result) => {
                                    window.Toast?.fire({ icon: 'error', title: 'Pembayaran gagal: ' + (result?.error_messages?.[0] || 'Unknown error') });
                                },
                                onClose: () => {}
                            });
                        });
                    });
                @endif

                // 2. Tombol Salin Nominal Pembayaran
                const copyAmountBtn = document.getElementById('copy-amount-btn');
                if (copyAmountBtn) {
                    const markCopied = () => {
                        const original = copyAmountBtn.textContent;
                        copyAmountBtn.textContent = 'Nominal Tersalin \u2713';
                        window.Toast?.fire({ icon: 'success', title: 'Nominal pembayaran berhasil disalin!' });
                        setTimeout(() => copyAmountBtn.textContent = original, 1800);
                    };

                    copyAmountBtn.addEventListener('click', async () => {
                        const amount = copyAmountBtn.dataset.amount || '';
                        if (!amount) return;
                        try {
                            if (navigator.clipboard?.writeText) {
                                await navigator.clipboard.writeText(amount);
                                markCopied();
                                return;
                            }
                        } catch {
                            // fallback
                        }
                        const tmp = document.createElement('textarea');
                        tmp.value = amount;
                        tmp.setAttribute('readonly', '');
                        tmp.style.position = 'fixed';
                        tmp.style.opacity = '0';
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        tmp.remove();
                        markCopied();
                    });
                }

                // 3. Pratinjau Foto Bukti Pembayaran Sebelum Diunggah
                const proofInput = document.getElementById('payment_proof');
                const previewWrap = document.getElementById('proof-preview-wrap');
                const previewImg = document.getElementById('proof-preview-img');
                if (proofInput && previewWrap && previewImg) {
                    proofInput.addEventListener('change', () => {
                        const file = proofInput.files?.[0];
                        if (!file) {
                            previewWrap.classList.add('hidden');
                            return;
                        }
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            previewImg.src = e.target.result;
                            previewWrap.classList.remove('hidden');
                        };
                        reader.readAsDataURL(file);
                    });
                }

                // 4. Hitung Mundur Batas Pembayaran
                const countdownEl = document.getElementById('payment-countdown');
                if (countdownEl) {
                    const deadlineUnix = parseInt(countdownEl.dataset.deadline || '0', 10);
                    if (deadlineUnix > 0) {
                        let countdownTimer = null;
                        const tick = () => {
                            const diff = deadlineUnix - Math.floor(Date.now() / 1000);
                            if (diff <= 0) {
                                countdownEl.textContent = '00:00';
                                if (countdownTimer) clearInterval(countdownTimer);
                                window.location.href = @json(route('payments.result', ['order' => $order, 'state' => 'kedaluwarsa']));
                                return;
                            }
                            const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                            const secs = String(diff % 60).padStart(2, '0');
                            countdownEl.textContent = `${mins}:${secs}`;
                        };
                        tick();
                        countdownTimer = setInterval(tick, 1000);
                    } else {
                        countdownEl.textContent = 'Menunggu Pembayaran';
                    }
                }

                // 5. Card Breadcrumb Navigation (existing logic preserved)
                const cardBreadcrumbs = document.querySelector('[data-card-breadcrumbs]');
                if (cardBreadcrumbs) {
                    const tabs = cardBreadcrumbs.querySelectorAll('[data-card-tab]');
                    const panels = document.querySelectorAll('[data-card-panel]');
                    const defaultTab = cardBreadcrumbs.dataset.defaultTab || 'qris';

                    const showPanel = (panelId) => {
                        panels.forEach(p => p.classList.add('hidden'));
                        const activePanel = document.querySelector('[data-card-panel="' + panelId + '"]');
                        if (activePanel) activePanel.classList.remove('hidden');

                        tabs.forEach(t => {
                            const isActive = t.dataset.cardTab === panelId;
                            t.classList.toggle('bg-[#593822]', isActive);
                            t.classList.toggle('text-white', isActive);
                            t.classList.toggle('border-[#593822]', isActive);
                            t.classList.toggle('bg-white', !isActive);
                            t.classList.toggle('text-[#593822]', !isActive);
                            t.classList.toggle('border-[#d9c8b4]', !isActive);
                        });
                    };

                    tabs.forEach(tab => {
                        tab.addEventListener('click', () => showPanel(tab.dataset.cardTab));
                    });

                    window.switchCardBreadcrumb = showPanel;
                    showPanel(defaultTab);
                }
            });
        </script>
    @endpush
@endsection