@extends('layouts.admin')

@section('title', 'Daftar Pesanan — Panel Admin')
@section('kicker', 'PESANAN')

@section('content')
    <div class="space-y-5">
        {{-- Breadcrumb Navigasi Kelola Pesanan --}}
        @include('partials.breadcrumb', ['items' => ['Panel Admin' => route('admin.dashboard'), 'Kelola Pesanan' => null]])

        {{-- Header Kelola Pesanan --}}
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end sm:gap-4">
            <div class="min-w-0">
                <h1 class="font-serif text-xl font-bold text-[#593822] sm:text-3xl">Kelola Pesanan</h1>
                <p class="mt-1 text-xs text-[#796b62]">
                    {{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY · HH:mm') }} WIB &middot;
                    @if(($waitingVerificationCount ?? 0) > 0)
                        <span class="font-bold text-blue-700">{{ $waitingVerificationCount }} menunggu tinjauan pembayaran</span> &bull;
                    @endif
                    <span class="font-semibold text-amber-800">{{ $unpaidCount }} belum dibayar</span> &bull;
                    <span class="font-semibold text-[#593822]">{{ $processingCount }} sedang diproduksi/dikemas</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-start gap-2 sm:shrink-0 sm:justify-end sm:gap-2.5">
                <a href="{{ route('admin.orders.recap') }}" class="btn-kelana-outline shrink-0 rounded-xl px-3.5 py-2 text-xs whitespace-nowrap">
                    Rekap Produksi
                </a>
                <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn-kelana-outline shrink-0 rounded-xl px-3.5 py-2 text-xs whitespace-nowrap">
                    Export CSV
                </a>
                <a href="{{ route('admin.orders.create') }}" class="btn-kelana-primary shrink-0 rounded-xl px-3.5 py-2 text-xs whitespace-nowrap">
                    + Buat Pesanan Manual WhatsApp
                </a>
            </div>
        </div>

        @php
            $hasActiveOrderFilter = $searchKeyword !== '' || $sourceFilter !== '' || $deliveryFilter !== '' || $paymentFilter !== '' || $statusFilter !== '' || $dateFilter !== '';
        @endphp

        {{-- Baris Filter Pesanan (Collapsible pada Mobile & Tablet < xl) --}}
        <div class="rounded-2xl border border-[#efe2ce] bg-white p-3.5 shadow-xs sm:p-4">
            <div class="flex items-center justify-between gap-2 xl:hidden">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-[#593822]">Filter &amp; Pencarian Pesanan</span>
                    @if($hasActiveOrderFilter)
                        <span class="rounded-full bg-[#593822] px-2 py-0.5 text-[10px] font-bold text-white">Aktif</span>
                    @endif
                </div>
                <button type="button" data-collapse-toggle="admin-orders-filter-body" aria-expanded="{{ $hasActiveOrderFilter ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-[#d9c8b4] bg-[#fcf3e3] px-2.5 py-1 text-[11px] font-bold text-[#593822]">
                    <span>{{ $hasActiveOrderFilter ? 'Sembunyikan' : 'Tampilkan' }}</span>
                    <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 {{ $hasActiveOrderFilter ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            <form id="admin-orders-filter-body" method="GET" action="{{ route('admin.orders.index') }}"
                class="{{ $hasActiveOrderFilter ? 'mt-3 flex' : 'hidden' }} flex-wrap items-end gap-3 xl:mt-0 xl:flex">
            <div class="min-w-[170px] flex-1">
                <label for="filter-order-q" class="kelana-label">Cari Order / Nama / HP</label>
                <input id="filter-order-q" type="text" name="q" value="{{ $searchKeyword }}" placeholder="BC-1040 atau nama..." class="kelana-input h-[42px] py-2 text-xs">
            </div>

            <div class="min-w-[140px] flex-1">
                <label for="filter-order-source" class="kelana-label">Sumber</label>
                <select id="filter-order-source" name="source" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Sumber: Semua</option>
                    <option value="website" @selected($sourceFilter === 'website')>Website</option>
                    <option value="whatsapp" @selected($sourceFilter === 'whatsapp')>WhatsApp Manual</option>
                </select>
            </div>

            <div class="min-w-[140px] flex-1">
                <label for="filter-order-delivery" class="kelana-label">Metode</label>
                <select id="filter-order-delivery" name="delivery_type" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Metode: Semua</option>
                    <option value="delivery" @selected($deliveryFilter === 'delivery')>Delivery / Kirim</option>
                    <option value="pickup" @selected($deliveryFilter === 'pickup')>Pickup / Ambil</option>
                </select>
            </div>

            <div class="min-w-[140px] flex-1">
                <label for="filter-order-payment" class="kelana-label">Status Bayar</label>
                <select id="filter-order-payment" name="payment_status" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Bayar: Semua</option>
                    <option value="menunggu_verifikasi" @selected($paymentFilter === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                    <option value="belum_dibayar" @selected($paymentFilter === 'belum_dibayar')>Belum Dibayar</option>
                    <option value="lunas" @selected($paymentFilter === 'lunas')>Lunas</option>
                    <option value="gagal" @selected($paymentFilter === 'gagal')>Gagal</option>
                    <option value="kedaluwarsa" @selected($paymentFilter === 'kedaluwarsa')>Kedaluwarsa</option>
                    <option value="dibatalkan" @selected($paymentFilter === 'dibatalkan')>Dibatalkan</option>
                    <option value="refund" @selected($paymentFilter === 'refund')>Refund</option>
                </select>
            </div>

            <div class="min-w-[145px] flex-1">
                <label for="filter-order-status" class="kelana-label">Status Pesanan</label>
                <select id="filter-order-status" name="status" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Status: Semua</option>
                    <option value="menunggu_pembayaran" @selected($statusFilter === 'menunggu_pembayaran')>Menunggu Pembayaran</option>
                    <option value="diproses" @selected($statusFilter === 'diproses')>Diproses</option>
                    <option value="dikemas" @selected($statusFilter === 'dikemas')>Dikemas</option>
                    <option value="dalam_pengiriman" @selected($statusFilter === 'dalam_pengiriman')>Dalam Pengiriman</option>
                    <option value="siap_diambil" @selected($statusFilter === 'siap_diambil')>Siap Diambil</option>
                    <option value="sampai_tujuan" @selected($statusFilter === 'sampai_tujuan')>Sampai Tujuan</option>
                    <option value="sudah_diambil" @selected($statusFilter === 'sudah_diambil')>Sudah Diambil</option>
                    <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
                    <option value="kedaluwarsa" @selected($statusFilter === 'kedaluwarsa')>Kedaluwarsa</option>
                </select>
            </div>

            <div class="min-w-[140px] flex-1">
                <label for="filter-order-date" class="kelana-label">Tanggal</label>
                <input id="filter-order-date" type="date" name="date" value="{{ $dateFilter }}" class="kelana-input h-[42px] py-2 text-xs">
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <button type="submit" class="btn-kelana-primary rounded-xl px-4 text-xs">Filter</button>
                @if($hasActiveOrderFilter)
                    <a href="{{ route('admin.orders.index') }}" class="btn-kelana-outline rounded-xl px-3 text-xs" title="Reset Filter">Reset</a>
                @endif
            </div>
        </form>
        </div>

        {{-- Daftar Pesanan --}}
        <div data-seamless-container="admin-orders-list" class="overflow-hidden rounded-2xl border border-[#efe2ce] bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-[#efe2ce] px-4 py-3.5 sm:px-6 sm:py-4">
                <div>
                    <h2 class="font-serif text-lg font-bold text-[#593822] sm:text-xl">Daftar Pesanan</h2>
                    <p class="text-xs text-[#796b62]">{{ $orders->total() }} transaksi ditemukan untuk dipantau.</p>
                </div>
            </div>

            {{-- Kumpulan Order Card Responsif Mobile & Tablet (< xl, termasuk iPad Mini & iPad Pro 13) --}}
            <div data-load-more-group class="grid grid-cols-1 gap-3 p-3 md:grid-cols-2 xl:hidden">
                @forelse($orders as $order)
                    @php
                        $payBadge = match($order->payment_status) {
                            'lunas' => 'bg-emerald-50 text-emerald-800',
                            'menunggu_verifikasi' => 'bg-blue-50 text-blue-700',
                            'belum_dibayar' => 'bg-amber-50 text-amber-800',
                            default => 'bg-red-50 text-red-700',
                        };
                        $orderBadge = match($order->order_status) {
                            'sampai_tujuan', 'sudah_diambil' => 'bg-emerald-50 text-emerald-800',
                            'menunggu_pembayaran' => 'bg-amber-50 text-amber-800',
                            'diproses', 'dikemas' => 'bg-[#f7ebd5] text-[#593822]',
                            'dalam_pengiriman', 'siap_diambil' => 'bg-violet-50 text-violet-800',
                            default => 'bg-red-50 text-red-800',
                        };
                    @endphp
                    <div data-load-more-item
                        class="{{ $loop->index >= 6 ? 'kelana-tablet-hidden' : '' }} flex flex-col justify-between rounded-2xl border border-[#d9c8b4]/85 bg-[#fdfbf6] p-3.5 text-xs shadow-2xs">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-[#593822] hover:underline">
                                        #{{ $order->order_number }}
                                    </a>
                                    <span class="ml-1.5 text-[10px] text-[#8f6743]">
                                        {{ $order->delivery_type === 'pickup' ? 'Pickup' : 'Delivery' }} &middot; {{ $order->source === 'whatsapp' ? 'WA' : 'Web' }}
                                    </span>
                                    <p class="mt-0.5 truncate font-bold text-[#2f2118]">{{ $order->customer_name }}</p>
                                    <p class="text-[11px] text-[#796b62]">{{ $order->customer_phone }} &middot; {{ $order->items->sum('quantity') }} item</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-bold text-[#2f2118]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                                    <p class="text-[10px] text-[#796b62]">{{ $order->scheduled_date?->locale('id')->isoFormat('D MMM YYYY') }}</p>
                                    <p class="text-[10px] text-[#8f7968]">{{ $order->scheduled_time_slot }}</p>
                                </div>
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $orderBadge }}">
                                    {{ $order->orderStatusLabel() }}
                                </span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $payBadge }}">
                                    {{ $order->paymentStatusLabel() }}
                                </span>
                                @if($order->latestPayment?->proof_path && $order->payment_status !== 'lunas')
                                    <button type="button"
                                        onclick="viewPaymentProof('{{ asset($order->latestPayment->proof_path) }}', '{{ $order->order_number }}', 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}', '{{ $order->latestPayment->proof_uploaded_at?->format('d M Y H:i') ?? '-' }} WIB')"
                                        class="inline-flex items-center gap-1 rounded-full bg-blue-600 px-2.5 py-0.5 text-[10px] font-bold text-white shadow-xs hover:bg-blue-700 transition">
                                        <span>Cek Bukti</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex items-center gap-2 border-t border-[#efe2ce] pt-2.5">
                            <a href="{{ route('admin.orders.show', $order) }}"
                                class="flex-1 rounded-lg bg-[#593822] px-3 py-1.5 text-center text-[11px] font-bold text-white hover:bg-[#492d1a]">
                                Ubah Status / Detail
                            </a>
                            <a href="{{ route('admin.orders.receipt', $order) }}"
                                class="rounded-lg border border-[#d9c8b4] bg-white px-3 py-1.5 text-center text-[11px] font-bold text-[#5e4d3e] hover:bg-[#fcf3e3]">
                                Nota
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-[#796b62] md:col-span-2">
                        Tidak ada pesanan yang cocok dengan filter pencarian.
                    </div>
                @endforelse

                @if($orders->count() > 6)
                    <div data-load-more-wrapper class="pt-1 md:col-span-2">
                        <button type="button" data-load-more-btn data-load-more-step="6"
                            class="btn-kelana-outline w-full rounded-xl text-xs">
                            Tampilkan Lebih Banyak (<span data-load-more-remaining>{{ $orders->count() - 6 }}</span> pesanan lagi)
                        </button>
                    </div>
                @endif
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <table class="min-w-full divide-y divide-[#efe2ce] text-left text-xs">
                    <thead class="bg-[#fcf3e3]/60 text-[11px] font-semibold text-[#8f6743]">
                        <tr>
                            <th class="px-4 py-3">No.</th>
                            <th class="px-3 py-3">Pelanggan</th>
                            <th class="px-3 py-3">Metode &amp; Sumber</th>
                            <th class="px-3 py-3">Tanggal Jadwal</th>
                            <th class="px-3 py-3">Total &amp; Item</th>
                            <th class="px-3 py-3">Bayar</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3e8d8]">
                        @forelse($orders as $order)
                            @php
                                $payBadge = match($order->payment_status) {
                                    'lunas' => 'text-emerald-800',
                                    'menunggu_verifikasi' => 'text-blue-700',
                                    'belum_dibayar' => 'text-amber-800',
                                    default => 'text-red-700',
                                };
                                $orderBadge = match($order->order_status) {
                                    'sampai_tujuan', 'sudah_diambil' => 'bg-emerald-50 text-emerald-800',
                                    'menunggu_pembayaran' => 'bg-amber-50 text-amber-800',
                                    'diproses', 'dikemas' => 'bg-[#f7ebd5] text-[#593822]',
                                    'dalam_pengiriman', 'siap_diambil' => 'bg-violet-50 text-violet-800',
                                    default => 'bg-red-50 text-red-800',
                                };
                            @endphp
                            <tr class="hover:bg-[#fcf3e3]/50">
                                <td class="px-5 py-3.5 align-top">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-[#593822] hover:underline">
                                        #{{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#2f2118]">{{ $order->customer_name }}</p>
                                    <p class="text-[11px] text-[#796b62]">{{ $order->customer_phone }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="font-semibold text-[#593822]">
                                        {{ $order->delivery_type === 'pickup' ? 'Ambil di toko' : 'Pengiriman' }}
                                    </span>
                                    <span class="mt-0.5 block text-[10px] text-[#8f6743]">
                                        {{ $order->source === 'whatsapp' ? 'WhatsApp' : 'Website' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 align-top text-[#5e4d3e]">
                                    <p class="font-medium">{{ $order->scheduled_date?->locale('id')->isoFormat('D MMM YYYY') }}</p>
                                    <p class="text-[10px] text-[#8f7968]">{{ $order->scheduled_time_slot }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#2f2118]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                                    <p class="text-[11px] text-[#796b62]">{{ $order->items->sum('quantity') }} item</p>
                                    <div class="mt-1.5 space-y-0.5 text-[11px] text-[#593822]">
                                        @foreach($order->items as $it)
                                            <p class="line-clamp-1" title="{{ $it->product_name }}{{ $it->variant_name ? ' ('.$it->variant_name.')' : '' }} x{{ $it->quantity }}">
                                                &bull; <span class="font-medium">{{ $it->product_name }}</span>
                                                @if($it->variant_name)
                                                    <span class="text-[10px] text-[#8f7968]">({{ $it->variant_name }})</span>
                                                @endif
                                                <span class="font-bold">x{{ $it->quantity }}</span>
                                            </p>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="font-bold {{ $payBadge }}">
                                        {{ $order->paymentStatusLabel() }}
                                    </span>
                                    @if($order->latestPayment?->proof_path && $order->payment_status !== 'lunas')
                                        <button type="button"
                                            onclick="viewPaymentProof('{{ asset($order->latestPayment->proof_path) }}', '{{ $order->order_number }}', 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}', '{{ $order->latestPayment->proof_uploaded_at?->format('d M Y H:i') ?? '-' }} WIB')"
                                            class="mt-1 inline-flex items-center gap-1 rounded bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white shadow-xs hover:bg-blue-700 transition"
                                            title="Buka bukti pembayaran pop-up modal tanpa pindah halaman">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            </svg>
                                            <span>Bukti (Pop-up)</span>
                                        </button>
                                    @endif
                                    <p class="mt-0.5 text-[10px] text-[#8f7968]">{{ $order->latestPayment?->channel_label ?? ($order->source === 'whatsapp' ? 'Manual WhatsApp' : 'Midtrans Snap') }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $orderBadge }}">
                                        {{ $order->orderStatusLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right align-top whitespace-nowrap">
                                    <div class="inline-flex flex-col gap-1">
                                        <a href="{{ route('admin.orders.show', $order) }}"
                                            class="rounded-full bg-[#f7ebd5] px-3 py-1 text-center text-[11px] font-bold text-[#593822] hover:bg-[#e8decb]">
                                            Ubah Status / Detail
                                        </a>
                                        <a href="{{ route('admin.orders.receipt', $order) }}"
                                            class="rounded-full border border-[#d9c8b4] bg-white px-3 py-0.5 text-center text-[10px] font-bold text-[#5e4d3e] hover:bg-[#fcf3e3]">
                                            Nota
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-sm text-[#796b62]">
                                    Belum ada pesanan yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="border-t border-[#efe2ce] px-4 py-3 sm:px-5" data-seamless-pagination>
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
