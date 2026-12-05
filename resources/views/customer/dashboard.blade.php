@extends('layouts.app')

@section('title', 'Dashboard Pelanggan — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
        {{-- Breadcrumb Navigasi Dashboard --}}
        @include('partials.breadcrumb', ['items' => ['Dashboard Pelanggan' => null]])

        <div class="flex flex-col gap-5 lg:flex-row lg:gap-6">
            @include('partials.customer-sidebar')

            <div class="min-w-0 flex-1 space-y-5 sm:space-y-6">
                {{-- Banner Sapaan Pelanggan Emas Karamel Persis Figma --}}
                <div class="relative overflow-hidden rounded-2xl bg-[#a4804f] px-4 py-4 text-white shadow-xs sm:px-8 sm:py-6">
                    <div class="relative z-10 max-w-md pr-16 sm:pr-0">
                        <h1 class="font-serif text-2xl font-bold sm:text-4xl">
                            Halo, {{ explode(' ', $user->name)[0] }}
                        </h1>
                        <p class="mt-2 max-w-md text-xs leading-relaxed text-[#fcf3e3]">
                            Selamat datang di dashboard kamu. Pantau pesanan dan notifikasi terbaru di sini.
                        </p>
                        @if($user->customer_code)
                            <span class="mt-3 inline-block rounded-full bg-[#593822]/85 px-3 py-0.5 text-[10px] font-bold text-white uppercase">
                                {{ $user->customer_code }}
                            </span>
                        @endif
                    </div>
                    <img src="{{ asset('images/kelana/brownie-fork.png') }}" alt="Brownies Kelana"
                        class="pointer-events-none absolute bottom-0 right-3 h-24 w-auto object-contain object-bottom drop-shadow-md sm:right-16 sm:h-36 md:right-24 md:h-40 lg:right-28">
                </div>

                {{-- Kartu Khusus: Cek Status Pembayaran (Point 2 & 1) --}}
                <div id="cek-pembayaran" class="rounded-2xl border border-[#d9c8b4] bg-white p-5 shadow-xs sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-[#efe2ce] pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#593822] text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="font-serif text-base sm:text-lg font-bold text-[#2f2118]">Cek Status Pembayaran</h2>
                                <p class="text-xs text-[#796b62]">Pantau status verifikasi mutasi QRIS pesanan Anda di sini.</p>
                            </div>
                        </div>
                        @php
                            $pendingOrder = $activeOrder && in_array($activeOrder->payment_status, ['belum_dibayar', 'menunggu_verifikasi'], true)
                                ? $activeOrder
                                : $orders->first(fn($o) => in_array($o->payment_status, ['belum_dibayar', 'menunggu_verifikasi'], true));
                        @endphp
                        @if($pendingOrder)
                            <span class="inline-flex items-center self-start sm:self-auto rounded-full px-3 py-1 text-xs font-bold {{ $pendingOrder->payment_status === 'menunggu_verifikasi' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $pendingOrder->paymentStatusLabel() }} ({{ $pendingOrder->order_number }})
                            </span>
                        @endif
                    </div>

                    @if($pendingOrder)
                        <div class="mt-4 rounded-xl border border-amber-200/80 bg-amber-50/60 p-4">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div class="text-xs space-y-1">
                                    <p class="font-bold text-[#593822] text-sm">
                                        Pesanan #{{ $pendingOrder->order_number }} &middot; Tagihan: Rp {{ number_format($pendingOrder->total_amount, 0, ',', '.') }}
                                    </p>
                                    <p class="text-[#6f5a4a] leading-relaxed">
                                        {{ $pendingOrder->payment_status === 'menunggu_verifikasi'
                                            ? 'Bukti bayar Anda sedang diverifikasi. Pengecekan bukti bayar dilakukan manual oleh tim kami, mohon bersabar.'
                                            : 'Pesanan menunggu pembayaran via QRIS Brownies Kelana. Segera selesaikan sebelum batas waktu habis.' }}
                                    </p>
                                    <p class="text-[11px] text-[#8f7968]">
                                        Butuh konfirmasi kilat? Hubungi admin via WhatsApp di <strong class="text-[#593822]">0812-3185-8544</strong>.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                    <a href="{{ route('payments.show', $pendingOrder) }}"
                                        class="btn-kelana-primary inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-xs font-bold shadow-xs">
                                        {{ $pendingOrder->payment_status === 'menunggu_verifikasi' ? 'Cek Bukti Bayar' : 'Bayar via QRIS' }}
                                    </a>
                                    <a href="https://wa.me/6281231858544?text=Halo%20Brownies%20Kelana,%20saya%20ingin%20cek%20pembayaran%20untuk%20pesanan%20{{ $pendingOrder->order_number }}"
                                        target="_blank" rel="noopener"
                                        class="btn-kelana-outline inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-xs font-bold">
                                        Hubungi WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl bg-[#fcf8f2] p-4 text-xs text-[#6f5a4a] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p>Saat ini tidak ada pesanan aktif yang menunggu pembayaran atau verifikasi manual.</p>
                            <a href="#riwayat-pesanan" class="text-xs font-bold text-[#593822] hover:underline">
                                Lihat Semua Riwayat Transaksi &darr;
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Banner Jika Email Belum Terverifikasi --}}
                @if(! $user->hasVerifiedEmail())
                    <div class="flex flex-col justify-between gap-3 rounded-2xl border border-[#8f6743]/50 bg-[#f7ebd5] p-4 sm:flex-row sm:items-center">
                        <div class="text-xs text-[#2f2118]">
                            <p class="font-bold text-[#593822]">&#9432; Akun belum terverifikasi</p>
                            <p class="mt-0.5 text-[#5e4d3e]">Halo {{ $user->name }}, {{ $user->email }}. Kirim ulang email verifikasi untuk melengkapi akunmu.</p>
                        </div>
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="btn-kelana-primary rounded-lg px-4 py-2 text-xs">
                                Kirim Ulang Email Verifikasi
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Kartu Pesanan Aktif & Track 5 Langkah Sesuai UI/UX --}}
                <div class="rounded-2xl border border-[#8f6743] bg-white p-4 shadow-xs sm:p-6">
                    <h2 class="font-serif text-base font-bold text-[#2f2118] sm:text-lg">Pesanan Aktif</h2>

                    @if($activeOrder)
                        @php
                            $firstItem = $activeOrder->items->first();
                            $stepKeys = $activeOrder->delivery_type === 'pickup'
                                ? ['menunggu_pembayaran', 'diproses', 'dikemas', 'siap_diambil', 'sudah_diambil']
                                : ['menunggu_pembayaran', 'diproses', 'dikemas', 'dalam_pengiriman', 'sampai_tujuan'];
                            $stepLabels = $activeOrder->delivery_type === 'pickup'
                                ? ['Menunggu Pembayaran', 'Diproses', 'Dikemas', 'Siap Diambil', 'Sudah Diambil']
                                : ['Menunggu Pembayaran', 'Diproses', 'Dikemas', 'Dalam Pengiriman', 'Sampai Tujuan'];
                            $currentIdx = array_search($activeOrder->order_status, $stepKeys, true);
                            $currentIdx = $currentIdx === false ? 0 : $currentIdx;
                        @endphp

                        <div class="mt-3 rounded-xl border border-[#8f6743]/70 bg-white p-3.5 sm:mt-4 sm:p-4">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center sm:gap-4">
                                <div class="flex items-start gap-3 sm:gap-4">
                                        <img src="{{ $firstItem?->product?->primaryImageUrl() ?? asset('images/kelana/prod-brownies-panggang.png') }}" loading="lazy"
                                        alt="{{ $firstItem?->product_name ?? 'Produk' }}"
                                        class="h-16 w-20 shrink-0 rounded-lg object-cover sm:h-20 sm:w-24">
                                    <div class="min-w-0 text-xs">
                                        <p class="text-xs font-bold leading-snug text-[#2f2118] sm:text-sm">
                                            {{ $firstItem?->product_name ?? 'Pesanan Kelana' }}
                                            @if($activeOrder->items->count() > 1)
                                                <span class="text-[11px] font-normal text-[#6f5a4a] sm:text-xs">(+{{ $activeOrder->items->count() - 1 }} lainnya)</span>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-[#796b62]">
                                            x{{ $activeOrder->items->sum('quantity') }} kotak &middot; {{ $firstItem?->variant_name ?? 'Reguler' }} &middot; {{ $activeOrder->order_number }}
                                        </p>
                                        <p class="mt-1.5 font-semibold text-[#2f2118] sm:mt-2">
                                            Rp {{ number_format($activeOrder->subtotal, 0, ',', '.') }}
                                            @if($activeOrder->shipping_fee > 0)
                                                <span class="block text-[10px] font-normal text-[#6f5a4a] sm:text-[11px]">+ Rp {{ number_format($activeOrder->shipping_fee, 0, ',', '.') }} (ongkir)</span>
                                            @endif
                                        </p>
                                        <p class="mt-1 text-[10px] text-[#796b62] sm:mt-2 sm:text-[11px]">
                                            Jadwal: {{ $activeOrder->scheduled_date?->locale('id')->isoFormat('D MMMM YYYY') }}, {{ $activeOrder->scheduled_time_slot }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#efe2ce] pt-2.5 sm:flex-col sm:items-end sm:border-t-0 sm:pt-0">
                                    <div class="flex items-center gap-2 sm:flex-col sm:items-end sm:gap-1">
                                        <span class="rounded-full bg-[#e8decb] px-2.5 py-0.5 text-[10px] font-semibold text-[#593822] sm:px-3 sm:text-[11px]">
                                            {{ $activeOrder->orderStatusLabel() }}
                                        </span>
                                        <p class="text-sm font-bold text-[#2f2118] sm:text-lg">
                                            Rp {{ number_format($activeOrder->total_amount, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    @if(in_array($activeOrder->payment_status, ['belum_dibayar', 'menunggu_verifikasi'], true))
                                        <a href="{{ route('payments.show', $activeOrder) }}"
                                            class="btn-kelana-primary rounded-lg px-4 py-1.5 text-[11px] sm:px-5 sm:py-2 sm:text-xs">
                                            {{ $activeOrder->payment_status === 'menunggu_verifikasi' ? 'Lihat Bukti Bayar' : 'Bayar via QRIS' }}
                                        </a>
                                    @else
                                        <a href="{{ route('orders.show', $activeOrder->order_number) }}"
                                            class="btn-kelana-outline rounded-lg px-3.5 py-1.5 text-[11px] sm:px-4 sm:py-2 sm:text-xs">
                                            Lihat Detail Pesanan
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Track 5 Langkah Horizontal Ikon Bulat (Konsisten di Mobile & Desktop) --}}
                        <div class="relative mt-4 grid grid-cols-5 gap-1 text-center sm:mt-6 sm:gap-2">
                            @foreach($stepLabels as $idx => $label)
                                @php $reached = $idx <= $currentIdx; @endphp
                                <div class="relative flex flex-col items-center">
                                    @if($idx < 4)
                                        <span class="pointer-events-none absolute left-1/2 top-3.5 h-0.5 w-full sm:top-4 {{ $idx < $currentIdx ? 'bg-[#593822]' : 'bg-[#d9c8b4]' }}"></span>
                                    @endif
                                    <div class="relative z-10 flex h-7 w-7 items-center justify-center rounded-full sm:h-9 sm:w-9 {{ $reached ? 'bg-[#593822] text-white' : 'bg-[#d8d3cc] text-white' }}">
                                        @if($idx === 0)
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        @elseif($idx === 1)
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" />
                                            </svg>
                                        @elseif($idx === 2)
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                            </svg>
                                        @elseif($idx === 3)
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                            </svg>
                                        @else
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                                            </svg>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-[9px] font-bold leading-tight sm:mt-1.5 sm:text-[10px] {{ $reached ? 'text-[#593822]' : 'text-[#796b62]' }}">{{ $label }}</p>
                                    <span class="mt-0.5 text-[8px] leading-tight text-[#9e8a79] sm:text-[9px]">{{ $reached ? 'Tercapai' : 'Belum tercapai' }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3.5 flex justify-end sm:mt-4">
                            <a href="{{ route('orders.show', $activeOrder->order_number) }}" class="text-xs font-bold text-[#593822] hover:underline">
                                Lihat Detail Lengkap &rarr;
                            </a>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl bg-[#fcf3e3] p-5 text-center">
                            <p class="text-xs font-semibold text-[#5e4d3e]">Belum ada pesanan yang sedang berlangsung.</p>
                            <a href="{{ route('products.index') }}" class="btn-kelana-primary mt-3 rounded-lg text-xs">Pesan Brownies Sekarang</a>
                        </div>
                    @endif
                </div>

                {{-- Baris Notifikasi Cepat & Pesan Apresiasi --}}
                <div class="grid items-center gap-5 md:grid-cols-12">
                    <a href="{{ route('notifications.index') }}"
                        class="flex items-center gap-3.5 rounded-xl border border-[#8f6743] bg-[#e8decb] p-4 transition hover:bg-[#efe2ce] md:col-span-5">
                        <span class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-[#593822]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            @if(($sharedCustomerUnreadCount ?? 0) > 0)
                                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">
                                    {{ $sharedCustomerUnreadCount }}
                                </span>
                            @endif
                        </span>
                        <div>
                            <p class="text-xs font-bold text-[#2f2118]">Notifikasi</p>
                            <p class="text-[11px] text-[#5e4d3e]">Kamu memiliki {{ $sharedCustomerUnreadCount ?? 0 }} notifikasi baru</p>
                        </div>
                    </a>

                    <div class="flex items-center gap-3.5 px-2 md:col-span-7">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center text-[#c2544f]">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-[#2f2118]">Terima kasih sudah percaya pada Brownies Kelana</p>
                            <p class="text-[11px] text-[#6f5a4a]">Semoga hari kamu selalu manis untuk setiap momennya</p>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Pesanan + Filter Tab Seamless (Tanpa Reload / Tanpa Lompat ke Atas) --}}
                <div id="riwayat-pesanan" data-seamless-container="customer-orders" class="scroll-mt-24 rounded-2xl border border-[#8f6743] bg-white p-4 shadow-xs sm:p-6">
                    <h2 class="font-serif text-base font-bold text-[#2f2118] sm:text-lg">Riwayat Pesanan</h2>

                    @php
                        $filterTabs = [
                            'semua' => 'Semua',
                            'menunggu_pembayaran' => 'Menunggu Pembayaran',
                            'diproses' => 'Diproses',
                            'dikirim' => 'Dikirim / Pickup',
                            'selesai' => 'Selesai',
                            'dibatalkan' => 'Dibatalkan',
                            'kedaluwarsa' => 'Kedaluwarsa',
                        ];
                    @endphp

                    <div class="mt-3 flex flex-wrap gap-1.5 sm:mt-4 sm:gap-2">
                        @foreach($filterTabs as $tabKey => $tabLabel)
                            <a href="{{ route('dashboard', $tabKey === 'semua' ? [] : ['status' => $tabKey]) }}"
                                data-seamless-link="customer-orders"
                                class="rounded-full border px-3 py-1 text-[11px] font-semibold transition sm:px-3.5 sm:text-xs {{ $statusFilter === $tabKey ? 'border-[#593822] bg-[#593822] text-white' : 'border-[#8f6743] bg-white text-[#593822] hover:bg-[#f7ebd5]' }}">
                                {{ $tabLabel }}
                            </a>
                        @endforeach
                    </div>

                    @if($orders->isEmpty())
                        <div class="mt-5 rounded-2xl border border-[#efe2ce] bg-[#fcf3e3] p-6 text-center sm:mt-6 sm:p-8">
                            <p class="text-sm font-bold text-[#593822]">Belum ada pesanan pada kategori ini</p>
                            <p class="mt-1 text-xs text-[#796b62]">Temukan pilihan produk favoritmu di katalog kami.</p>
                            <a href="{{ route('products.index') }}" class="btn-kelana-primary mt-4 rounded-lg text-xs">Jelajahi Produk</a>
                        </div>
                    @else
                        {{-- Kumpulan Order Card Vertikal (Ringkas di Mobile dengan Load More + Simetris di Desktop) --}}
                        <div data-load-more-group class="mt-4 space-y-2.5 sm:mt-5 sm:space-y-3">
                            @foreach($orders as $order)
                                @php
                                    $orderThumb = $order->items->first()?->product?->primaryImageUrl() ?? asset('images/kelana/prod-brownies-panggang.png');
                                    $isHiddenOnMobile = $loop->index >= 4;
                                @endphp
                                <div data-load-more-item
                                    class="{{ $isHiddenOnMobile ? 'kelana-mobile-hidden' : '' }} rounded-xl border border-[#d9c8b4]/80 bg-[#fdfbf6] p-3.5 shadow-2xs transition hover:border-[#8f6743] hover:bg-white sm:flex sm:items-center sm:justify-between sm:gap-4 sm:p-4">
                                    <div class="flex min-w-0 flex-1 items-start gap-3 sm:items-center">
                                        <img src="{{ $orderThumb }}" alt="{{ $order->order_number }}" loading="lazy" class="h-12 w-12 shrink-0 rounded-lg border border-[#efe2ce] object-cover">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center justify-between gap-1 sm:hidden">
                                                <span class="text-[11px] font-bold text-[#593822]">{{ $order->order_number }}</span>
                                                <span class="text-[10px] font-medium text-[#796b62]">{{ $order->scheduled_date?->locale('id')->isoFormat('D MMM YYYY') }}</span>
                                            </div>
                                            <p class="mt-0.5 line-clamp-2 text-xs font-bold leading-snug text-[#2f2118] sm:mt-0 sm:line-clamp-none">
                                                {{ $order->items->map(fn ($i) => $i->quantity.'x '.$i->product_name)->implode(', ') }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] text-[#796b62]">
                                                <span class="hidden sm:inline">{{ $order->order_number }} &middot; </span>{{ $order->items->sum('quantity') }} kotak &middot;
                                                <strong class="text-[#593822]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Susunan Rapi & Simetris: Status, Tanggal, Aksi --}}
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#efe2ce] pt-2.5 sm:mt-0 sm:grid sm:shrink-0 sm:grid-cols-[140px_108px_132px] sm:items-center sm:gap-3.5 sm:border-t-0 sm:pt-0">
                                        <div class="flex flex-row flex-wrap items-center gap-1 sm:flex-col sm:items-center">
                                            <span class="rounded-full px-2.5 py-0.5 text-center text-[10px] font-bold
                                                {{ in_array($order->order_status, ['dibatalkan', 'kedaluwarsa'], true) ? 'bg-red-100 text-red-700' : 'bg-[#e8decb] text-[#593822]' }}">
                                                {{ $order->orderStatusLabel() }}
                                            </span>
                                            <span class="rounded-full px-2.5 py-0.5 text-center text-[10px] font-bold
                                                {{ $order->payment_status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-[#f7ebd5] text-[#8f6743]' }}">
                                                {{ $order->paymentStatusLabel() }}
                                            </span>
                                        </div>

                                        <span class="hidden text-[11px] font-medium text-[#6f5a4a] sm:block sm:text-center">
                                            {{ $order->scheduled_date?->locale('id')->isoFormat('D MMMM YYYY') }}
                                        </span>

                                        <div class="flex w-full gap-2 sm:w-full sm:flex-col sm:gap-1.5">
                                            <a href="{{ route('orders.show', $order->order_number) }}"
                                                class="flex-1 rounded-lg border border-[#8f6743] bg-white px-3 py-1.5 text-center text-[11px] font-bold text-[#593822] transition hover:bg-[#f7ebd5] sm:w-full sm:flex-none sm:py-1">
                                                Detail
                                            </a>
                                            @if(in_array($order->payment_status, ['belum_dibayar', 'menunggu_verifikasi'], true))
                                                <a href="{{ route('payments.show', $order) }}"
                                                    class="flex-1 rounded-lg bg-[#593822] px-3 py-1.5 text-center text-[11px] font-bold text-white transition hover:bg-[#492d1a] sm:w-full sm:flex-none sm:py-1">
                                                    {{ $order->payment_status === 'menunggu_verifikasi' ? 'Cek Bukti Bayar' : 'Bayar QRIS' }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            @if($orders->count() > 4)
                                <div data-load-more-wrapper class="pt-1 text-center md:hidden">
                                    <button type="button" data-load-more-btn data-load-more-step="4"
                                        class="btn-kelana-outline w-full rounded-xl text-xs">
                                        Tampilkan Pesanan Lainnya (<span data-load-more-remaining>{{ $orders->count() - 4 }}</span> lagi)
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="mt-5 sm:mt-6" data-seamless-pagination>
                            {{ $orders->links() }}
                        </div>
                    @endif
                </div>

                @include('partials.customer-help-banner')
            </div>
        </div>
    </section>
@endsection
