@extends('layouts.admin')

@section('title', 'Detail Pesanan '.$order->order_number.' — Panel Admin')
@section('kicker', 'DETAIL & OPERASIONAL PESANAN')

@section('content')
    @php
        $payBadge = match($order->payment_status) {
            'lunas' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'menunggu_verifikasi' => 'border-blue-200 bg-blue-50 text-blue-800',
            'belum_dibayar' => 'border-amber-200 bg-amber-50 text-amber-800',
            default => 'border-red-200 bg-red-50 text-red-800',
        };
        $orderBadge = match($order->order_status) {
            'sampai_tujuan', 'sudah_diambil' => 'bg-emerald-50 text-emerald-800',
            'menunggu_pembayaran' => 'bg-amber-50 text-amber-800',
            'diproses', 'dikemas' => 'bg-blue-50 text-blue-800',
            'dalam_pengiriman', 'siap_diambil' => 'bg-violet-50 text-violet-800',
            default => 'bg-red-50 text-red-800',
        };
    @endphp

    <div class="space-y-6">
        {{-- Breadcrumb Navigasi Admin Pesanan --}}
        @include('partials.breadcrumb', ['items' => ['Panel Admin' => route('admin.dashboard'), 'Pesanan' => route('admin.orders.index'), $order->order_number => null]])

        {{-- Header Order & Aksi Utama --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-serif text-xl font-bold lining-nums text-[#28211c]">{{ $order->order_number }}</h1>
                    <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $orderBadge }}">
                        {{ $order->orderStatusLabel() }}
                    </span>
                    <span class="rounded-full border px-3 py-0.5 text-xs font-bold {{ $payBadge }}">
                        {{ $order->paymentStatusLabel() }}
                    </span>
                    <span class="rounded bg-[#f9eddd] px-2 py-0.5 text-[11px] font-bold text-[#52311a]">
                        {{ $order->source === 'whatsapp' ? 'WhatsApp Manual' : 'Website' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-[#796b62]">
                    Dibuat pada {{ $order->created_at?->locale('id')->isoFormat('D MMMM YYYY, HH:mm') }} WIB
                    &bull; Jadwal: <strong class="text-[#52311a]">{{ $order->scheduled_date?->locale('id')->isoFormat('dddd, D MMM YYYY') }} ({{ $order->scheduled_time_slot }})</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.orders.index') }}" class="btn-kelana-outline text-xs">&larr; Daftar</a>
                <a href="{{ route('admin.orders.edit', $order) }}" class="btn-kelana-outline text-xs">Edit Detail</a>
                <a href="{{ route('admin.orders.receipt', $order) }}" class="btn-kelana-outline text-xs">Cetak Nota</a>
                <a href="{{ $customerWhatsappUrl }}" target="_blank" rel="noopener"
                    class="btn-kelana-success text-xs">
                    <span>Chat WhatsApp</span>
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                    </svg>
                </a>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Kolom Kiri (8 kolom): Navigasi Breadcrumb Kartu, Rincian Item, Penerima & Log --}}
            <div class="space-y-4 lg:col-span-8">

                {{-- Navigasi Breadcrumb Kartu: Menghemat Screen & Anti Terpotong --}}
                <nav data-card-breadcrumbs data-default-tab="items"
                    class="flex flex-wrap items-center justify-start gap-1.5 rounded-2xl border border-[#d9c8b4] bg-white/95 p-2 shadow-xs sm:justify-between">
                    <button type="button" data-card-tab="items"
                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                        <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">1</span>
                        <span>Rincian Item</span>
                    </button>

                    <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>

                    <button type="button" data-card-tab="customer"
                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                        <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">2</span>
                        <span>Pemesan &amp; Kirim</span>
                    </button>

                    <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>

                    <button type="button" data-card-tab="logs"
                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                        <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">3</span>
                        <span>Log Aktivitas</span>
                    </button>
                </nav>

                {{-- Panel 1: Rincian Item & Tagihan --}}
                <div data-card-panel="items" class="space-y-4">
                    <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-semibold text-[#52311a]">Rincian Item &amp; Pembayaran</h2>
                    <div class="mt-4 divide-y divide-[#efe7dc]">
                        @foreach($order->items as $item)
                            <div class="flex items-start justify-between gap-4 py-3 text-xs">
                                <div>
                                    <p class="font-bold text-[#28211c]">
                                        {{ $item->quantity }}x {{ $item->product_name }}
                                        @if($item->variant_name)
                                            <span class="font-normal text-[#796b62]">({{ $item->variant_name }})</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-[#8d7d70]">@ Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                                    @if($item->custom_note)
                                        <p class="mt-1 inline-block rounded bg-[#fdfbf6] px-2 py-0.5 text-[11px] font-medium text-[#52311a]">
                                            Tulisan Kue: "{{ $item->custom_note }}"
                                        </p>
                                    @endif
                                </div>
                                <p class="shrink-0 whitespace-nowrap font-bold text-[#28211c]">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if($order->customer_note)
                        <div class="mt-3 rounded-xl border border-[#efe7dc] bg-[#fdfbf6] p-3 text-xs text-[#5e524a]">
                            <strong class="text-[#52311a]">Catatan Pesanan:</strong> {{ $order->customer_note }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-1.5 border-t border-[#efe7dc] pt-4 text-xs">
                        <div class="flex justify-between text-[#5e524a]">
                            <span>Subtotal Produk</span>
                            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#5e524a]">
                            <span>Ongkos Kirim ({{ $order->delivery_type === 'pickup' ? 'Pickup' : ($order->shipping_method_snapshot ?? 'Delivery') }})</span>
                            <span>Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-1 text-sm font-bold text-[#52311a]">
                            <span>Total Pembayaran</span>
                            <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- Info Pembayaran Pesanan --}}
                    @if($order->latestPayment)
                        @php $payment = $order->latestPayment; @endphp
                        <div class="mt-4 rounded-xl border border-[#e8dfd3] bg-[#fdfbf6] p-4 text-xs space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-[#52311a]">Informasi Pembayaran</p>
                                <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold {{ $payBadge }}">
                                    {{ $order->paymentStatusLabel() }}
                                </span>
                            </div>
                            <div class="grid gap-1.5 text-[#5e524a] sm:grid-cols-2">
                                <p>Metode: <strong>{{ $payment->channel_label ?? ($order->source === 'whatsapp' ? 'Manual WhatsApp' : 'Midtrans Snap') }}</strong></p>
                                <p>Waktu Lunas: <strong>{{ $order->paid_at ? $order->paid_at->format('d M Y H:i').' WIB' : 'Belum diverifikasi' }}</strong></p>
                                @if($payment->sender_name)
                                    <p>Pengirim / Bank / E-Wallet: <strong>{{ $payment->sender_name }}</strong></p>
                                @endif
                                @if($payment->proof_uploaded_at)
                                    <p>Waktu Unggah Bukti: <strong>{{ $payment->proof_uploaded_at->format('d M Y H:i') }} WIB</strong></p>
                                @endif
                                @if($payment->verifier)
                                    <p>Diverifikasi Oleh: <strong>{{ $payment->verifier->name }} ({{ $payment->verified_at?->format('d M Y H:i') }} WIB)</strong></p>
                                @endif
                            </div>

                            @if($payment->customer_payment_note)
                                <p class="rounded-lg bg-white px-3 py-2 text-[11px] text-[#5e524a]">
                                    <strong class="text-[#52311a]">Catatan Pembayaran Pelanggan:</strong> {{ $payment->customer_payment_note }}
                                </p>
                            @endif

                            @if($payment->rejection_reason)
                                <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11px] text-red-800">
                                    <strong>Alasan Penolakan Terakhir:</strong> {{ $payment->rejection_reason }}
                                </p>
                            @endif

                            @if($payment->proof_path)
                                <div class="border-t border-[#efe7dc] pt-3">
                                    <p class="mb-2 text-[11px] font-bold text-[#52311a]">Lampiran Bukti Pembayaran QRIS:</p>
                                    <div class="flex flex-wrap items-start gap-4">
                                        <button type="button"
                                            onclick="viewPaymentProof('{{ asset($payment->proof_path) }}', '{{ $order->order_number }}', 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}', '{{ $payment->proof_uploaded_at?->format('d M Y H:i') ?? '-' }} WIB')"
                                            class="block shrink-0 text-left group">
                                            <img src="{{ asset($payment->proof_path) }}" alt="Bukti Pembayaran QRIS {{ $order->order_number }}" loading="lazy"
                                                class="h-44 w-44 rounded-xl border border-[#d6c5b3] bg-white object-cover shadow-xs transition group-hover:scale-[1.02] group-hover:shadow-md cursor-pointer">
                                        </button>
                                        <div class="space-y-2.5 text-[11px] text-[#5e524a]">
                                            <p>Lihat bukti transfer secara instan melalui pop-up modal tanpa perlu berpindah atau meninggalkan halaman ini.</p>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <button type="button"
                                                    onclick="viewPaymentProof('{{ asset($payment->proof_path) }}', '{{ $order->order_number }}', 'Rp {{ number_format($order->total_amount, 0, ',', '.') }}', '{{ $payment->proof_uploaded_at?->format('d M Y H:i') ?? '-' }} WIB')"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#8f6743] bg-white px-3.5 py-2 font-bold text-[#52311a] hover:bg-[#f7ebd5] transition shadow-2xs">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>Lihat Bukti Bayar (Pop-up)</span>
                                                </button>
                                                <a href="{{ asset($payment->proof_path) }}" target="_blank" rel="noopener"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-3 py-2 text-[#796b62] hover:bg-[#efe7dc] transition">
                                                    <span>Buka di Tab Baru</span> &nearr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @elseif($order->payment_status !== 'lunas' && $payment->gateway !== 'midtrans_snap')
                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800">
                                    Menunggu konfirmasi pelunasan manual oleh admin (khusus pesanan manual WhatsApp).
                                </p>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 flex justify-end border-t border-[#efe7dc] pt-3">
                        <button type="button" onclick="switchCardBreadcrumb('customer')"
                            class="text-xs font-bold text-[#52311a] hover:underline inline-flex items-center gap-1">
                            <span>Lanjut ke Data Pemesan &amp; Kirim</span> &rarr;
                        </button>
                    </div>
                </div>
            </div>

            {{-- Panel 2: Data Pelanggan & Penerimaan --}}
            <div data-card-panel="customer" class="space-y-4 hidden">
                <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-[#52311a]">Pemesan &amp; Informasi Penerimaan</h2>
                        <span class="rounded-full bg-[#f9eddd] px-3 py-0.5 text-[11px] font-bold text-[#52311a]">
                            {{ $customerOrderCount > 1 ? 'Pelanggan Berulang · '.$customerOrderCount.' order' : 'Pelanggan Baru' }}
                        </span>
                    </div>

                    <div class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
                        <div class="rounded-xl bg-[#fdfbf6] p-3.5">
                            <p class="text-[11px] font-bold text-[#936b49] uppercase">Pemesan</p>
                            <p class="mt-1 font-bold text-[#28211c]">{{ $order->customer_name }}</p>
                            <p class="text-[#5e524a]">WA: {{ $order->customer_phone }}</p>
                            @if($order->customer_email)
                                <p class="text-[#5e524a]">Email: {{ $order->customer_email }}</p>
                            @endif
                            @if($order->user)
                                <a href="{{ route('admin.customers.show', $order->user) }}" class="mt-2 inline-block font-bold text-[#52311a] hover:underline">
                                    Lihat Profil Pelanggan ({{ $order->user->customer_code }}) &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="rounded-xl bg-[#fdfbf6] p-3.5">
                            <p class="text-[11px] font-bold text-[#936b49] uppercase">
                                {{ $order->delivery_type === 'pickup' ? 'Pengambilan (Pickup)' : 'Penerima & Alamat' }}
                            </p>
                            <p class="mt-1 font-bold text-[#28211c]">{{ $order->recipient_name }} ({{ $order->recipient_phone }})</p>
                            @if($order->delivery_type === 'pickup')
                                <p class="mt-1 font-semibold text-[#52311a]">{{ $order->pickupLocation?->name }}</p>
                                <p class="text-[#5e524a]">{{ $order->pickupLocation?->address }}</p>
                            @else
                                <p class="mt-1 text-[#5e524a]">{{ $order->delivery_address }}</p>
                                @if($order->delivery_address_detail)
                                    <p class="text-[#796b62]">Patokan: {{ $order->delivery_address_detail }}</p>
                                @endif
                                @if($order->delivery_distance_km)
                                    <p class="mt-1 text-[11px] font-semibold text-[#52311a]">
                                        Jarak dari Dapur: {{ number_format($order->delivery_distance_km, 1, ',', '.') }} km
                                    </p>
                                @endif
                                @if($order->maps_url)
                                    <a href="{{ $order->maps_url }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 font-bold text-[#52311a] hover:underline">
                                        <span>Buka Titik di Maps</span>
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                        </svg>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Form Kurir & Bukti Pengiriman (Khusus Delivery) --}}
                @if($order->delivery_type === 'delivery' && !in_array($order->order_status, ['dibatalkan', 'kedaluwarsa']))
                    <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                        <h2 class="text-sm font-semibold text-[#52311a]">Kurir Pengiriman &amp; Foto Bukti Sampai</h2>
                        <form method="POST" action="{{ route('admin.orders.update-courier', $order) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="courier_name" class="kelana-label">Nama Kurir / Driver *</label>
                                    <input id="courier_name" name="courier_name" type="text" value="{{ old('courier_name', $order->courier_name) }}"
                                        required placeholder="Contoh: Pak Budi (Kurir Internal / Lalamove)" class="kelana-input text-xs">
                                </div>
                                <div>
                                    <label for="courier_phone" class="kelana-label">Nomor HP Kurir (Hanya Angka) *</label>
                                    <input id="courier_phone" name="courier_phone" type="tel" inputmode="numeric" pattern="[0-9]*"
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                        value="{{ old('courier_phone', $order->courier_phone) }}"
                                        placeholder="081234567890" class="kelana-input text-xs">
                                    @if($order->courier_phone)
                                        <a href="https://wa.me/{{ \App\Models\StoreSetting::normalizePhone($order->courier_phone) }}" target="_blank" rel="noopener"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline">
                                            <span>Hubungi WA Kurir</span>
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                                <div>
                                    <label for="courier_vehicle_plate" class="kelana-label">Plat Nomor Kendaraan</label>
                                    <input id="courier_vehicle_plate" name="courier_vehicle_plate" type="text" value="{{ old('courier_vehicle_plate', $order->courier_vehicle_plate) }}"
                                        placeholder="W 1234 AB" class="kelana-input text-xs">
                                </div>
                                <div>
                                    <label for="received_by" class="kelana-label">Nama Penerima Paket</label>
                                    <input id="received_by" name="received_by" type="text" value="{{ old('received_by', $order->received_by) }}"
                                        placeholder="Nama penerima di lokasi" class="kelana-input text-xs">
                                </div>
                            </div>

                            <div>
                                <label for="delivery_proof" class="kelana-label">Foto Bukti Pengiriman (otomatis dikompres, maks 2MB)</label>
                                <input id="delivery_proof" name="delivery_proof" type="file" accept="image/*" class="kelana-input py-1.5 text-xs">
                                <p data-upload-compress-status class="mt-1 hidden text-[11px] font-medium text-emerald-700"></p>
                                @if($order->delivery_proof_path)
                                    <div class="mt-3">
                                        <p class="mb-1 text-[11px] font-semibold text-emerald-700">Foto bukti tersimpan saat ini:</p>
                                        <img src="{{ asset($order->delivery_proof_path) }}" alt="Bukti Pengiriman" loading="lazy"
                                            class="h-36 rounded-xl border border-[#e8dfd3] object-cover">
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs">
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="mark_in_delivery" value="1" class="rounded border-[#b18950] text-[#52311a]">
                                    <span>Sekaligus ubah status ke <strong>Dalam Pengiriman</strong></span>
                                </label>
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="mark_delivered" value="1" class="rounded border-[#b18950] text-emerald-700">
                                    <span>Sekaligus tandai <strong>Sampai Tujuan</strong></span>
                                </label>
                            </div>

                            <button type="submit" class="btn-kelana-primary px-4 py-2 text-xs">
                                Simpan Info Kurir &amp; Bukti
                            </button>
                        </form>
                    </div>
                @endif

                <div class="flex items-center justify-between rounded-xl border border-[#e8dfd3] bg-white p-3.5 shadow-2xs">
                    <button type="button" onclick="switchCardBreadcrumb('items')"
                        class="text-xs font-bold text-[#52311a] hover:underline inline-flex items-center gap-1">
                        &larr; <span>Kembali ke Rincian Item</span>
                    </button>
                    <button type="button" onclick="switchCardBreadcrumb('logs')"
                        class="text-xs font-bold text-[#52311a] hover:underline inline-flex items-center gap-1">
                        <span>Lihat Log Riwayat Pesanan</span> &rarr;
                    </button>
                </div>
            </div>

            {{-- Panel 3: Riwayat Log Aktivitas Pesanan --}}
            <div data-card-panel="logs" class="space-y-4 hidden">
                <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-semibold text-[#52311a]">Riwayat Aktivitas &amp; Audit Pesanan</h2>
                    <div class="mt-4 space-y-3">
                        @forelse($order->logs as $log)
                            <div class="flex gap-3 border-l-2 border-[#b18950] pl-3 text-xs">
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="font-bold text-[#28211c]">{{ $log->title }}</p>
                                        <span class="text-[10px] text-[#8d7d70]">{{ $log->created_at?->format('d M Y H:i') }} WIB</span>
                                    </div>
                                    <p class="mt-0.5 text-[#5e524a]">{{ $log->description }}</p>
                                    <p class="mt-0.5 text-[10px] text-[#936b49]">Oleh: {{ $log->actor_name }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#796b62]">Belum ada catatan riwayat.</p>
                        @endforelse
                    </div>

                    <div class="mt-4 flex justify-start border-t border-[#efe7dc] pt-3">
                        <button type="button" onclick="switchCardBreadcrumb('customer')"
                            class="text-xs font-bold text-[#52311a] hover:underline inline-flex items-center gap-1">
                            &larr; <span>Kembali ke Data Pemesan</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

            {{-- Kolom Kanan (4 kolom): Kontrol Status, Pelunasan Manual, Pembatalan & Ulasan --}}
            <div class="space-y-5 lg:col-span-4">
                {{-- Verifikasi Pembayaran Manual (QRIS) oleh Admin --}}
                @php
                    $isMidtransPayment = $order->latestPayment?->gateway === 'midtrans_snap';
                @endphp
                @if($order->payment_status !== 'lunas' && !in_array($order->order_status, ['dibatalkan', 'kedaluwarsa']))
                    @if($isMidtransPayment)
                        <div class="rounded-2xl border border-blue-300 bg-blue-50/70 p-5 shadow-xs space-y-4">
                            <div>
                                <h3 class="text-sm font-bold text-blue-950">Pembayaran Midtrans Snap</h3>
                                <p class="mt-1 text-xs text-blue-900">
                                    Pesanan ini menggunakan Midtrans Snap. Status pembayaran diperbarui otomatis oleh webhook Midtrans.
                                    Jika terlambat, pelanggan dapat mengganti token pembayaran baru atau menggunakan Cek Status.
                                </p>
                            </div>
                            <a href="{{ route('payments.check-status', $order) }}" class="btn-kelana-primary block w-full text-center text-xs">
                                Cek Status Pembayaran
                            </a>
                        </div>
                    @else
                        <div class="rounded-2xl border {{ $order->payment_status === 'menunggu_verifikasi' ? 'border-blue-300 bg-blue-50/70' : 'border-amber-300 bg-amber-50' }} p-5 shadow-xs space-y-4">
                            <div>
                                <h3 class="text-sm font-bold {{ $order->payment_status === 'menunggu_verifikasi' ? 'text-blue-950' : 'text-amber-900' }}">
                                    Verifikasi Pembayaran Manual (QRIS)
                                </h3>
                                <p class="mt-1 text-xs {{ $order->payment_status === 'menunggu_verifikasi' ? 'text-blue-900' : 'text-amber-800' }}">
                                    @if($order->latestPayment?->proof_path)
                                        Pelanggan telah melampirkan bukti pembayaran QRIS. Periksa kecocokan nominal <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> di mutasi rekening/QRIS, lalu klik verifikasi berhasil.
                                    @else
                                        Verifikasi pembayaran dilakukan secara manual oleh admin setelah dana masuk ke QRIS Brownies Kelana (baik lewat bukti unggahan website maupun WhatsApp).
                                    @endif
                                </p>
                            </div>

                            <form method="POST" action="{{ route('admin.orders.mark-paid', $order) }}"
                                data-swal-confirm="Konfirmasi pembayaran QRIS untuk pesanan {{ $order->order_number }} sebesar Rp {{ number_format($order->total_amount, 0, ',', '.') }} sudah diterima &amp; valid?"
                                data-swal-title="Verifikasi Pembayaran QRIS"
                                data-swal-icon="question"
                                data-swal-confirm-text="Ya, Pembayaran Valid"
                                data-swal-cancel-text="Periksa Lagi"
                                data-swal-confirm-color="#047857">
                                @csrf
                                <button type="submit"
                                    class="btn-kelana-success w-full text-xs">
                                    &#10003; Verifikasi Pembayaran Berhasil (Lunas &amp; Proses)
                                </button>
                            </form>

                            @if($order->latestPayment?->proof_path)
                                <div class="border-t border-blue-200/80 pt-3">
                                    <form method="POST" action="{{ route('admin.orders.reject-payment', $order) }}" class="space-y-2">
                                        @csrf
                                        <label for="rejection_reason" class="block text-[11px] font-bold text-red-800">
                                            Atau Tolak Bukti Pembayaran (Minta Unggah Ulang):
                                        </label>
                                        <input id="rejection_reason" name="rejection_reason" type="text" required
                                            placeholder="Contoh: Nominal tidak sesuai / gambar buram"
                                            class="kelana-input bg-white py-1.5 text-xs">
                                        <button type="submit"
                                            class="btn-kelana-outline w-full border-red-300 text-xs text-red-700 hover:bg-red-50">
                                            Tolak Bukti Pembayaran
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif

                {{-- Perbarui Progres Status Pesanan --}}
                @if(!in_array($order->order_status, ['dibatalkan', 'kedaluwarsa']))
                    <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                        <h3 class="text-sm font-semibold text-[#52311a]">Perbarui Status Pesanan</h3>
                        <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" class="mt-4 space-y-3">
                            @csrf
                            <div>
                                <label for="order_status" class="kelana-label">Status Progres</label>
                                <select id="order_status" name="order_status" class="kelana-input text-xs">
                                    @foreach($availableStatuses as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}" @selected($order->order_status === $statusKey)>{{ $statusLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="status_received_by" class="kelana-label">Diterima / Diambil Oleh (Opsional)</label>
                                <input id="status_received_by" name="received_by" type="text" value="{{ old('received_by', $order->received_by) }}"
                                    placeholder="{{ $order->recipient_name }}" class="kelana-input text-xs">
                            </div>
                            <div>
                                <label for="status_note" class="kelana-label">Catatan untuk Pelanggan / Log</label>
                                <textarea id="status_note" name="status_note" rows="2" placeholder="Contoh: Brownies selesai dipanggang dan sedang dikemas." class="kelana-input text-xs"></textarea>
                            </div>
                            <button type="submit" class="btn-kelana-primary w-full py-2 text-xs">
                                Simpan Perubahan Status
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Ulasan Pelanggan jika Sudah Ada --}}
                @if($order->review)
                    <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
                        <h3 class="text-sm font-semibold text-[#52311a]">Ulasan Pelanggan</h3>
                        <p class="mt-2 text-xs font-bold text-amber-600">{{ str_repeat('★', $order->review->rating) }} ({{ $order->review->rating }}/5)</p>
                        <p class="mt-1 text-xs text-[#5e524a]">"{{ $order->review->comment }}"</p>
                        <a href="{{ route('admin.reviews.show', $order->review) }}" class="mt-2 inline-block text-xs font-bold text-[#52311a] hover:underline">
                            Moderasi &amp; Balas Ulasan &rarr;
                        </a>
                    </div>
                @endif

                {{-- Pembatalan / Hapus Arsip Pesanan --}}
                @if(!in_array($order->order_status, ['dibatalkan', 'kedaluwarsa']))
                    <div class="rounded-2xl border border-red-200 bg-white p-4 shadow-xs sm:p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-red-800">Batalkan Pesanan</h3>
                            <button type="button" data-collapse-toggle="admin-cancel-order-body" aria-expanded="false"
                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700 lg:hidden">
                                <span>Buka</span>
                                <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>
                        <div id="admin-cancel-order-body" class="hidden lg:block">
                            <p class="mt-1 text-[11px] text-[#796b62]">
                                Pembatalan wajib menyertakan alasan agar terekam di riwayat pelanggan.
                            </p>
                            <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    <label for="cancellation_reason" class="kelana-label text-red-800">Alasan Pembatalan *</label>
                                    <input id="cancellation_reason" name="cancellation_reason" type="text" required
                                        placeholder="Contoh: Dibatalkan atas permintaan pelanggan via WA" class="kelana-input text-xs">
                                </div>
                                @if($order->payment_status === 'lunas')
                                    <label class="inline-flex items-center gap-2 text-xs text-[#5e524a]">
                                        <input type="checkbox" name="mark_refund" value="1" class="rounded border-red-300 text-red-700">
                                        <span>Tandai status pembayaran menjadi Refund</span>
                                    </label>
                                @endif
                                <button type="submit" class="btn-kelana-danger w-full text-xs">
                                    Batalkan Pesanan Ini
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl border border-red-200 bg-red-50/60 p-5 shadow-xs">
                        <h3 class="text-sm font-semibold text-red-800">Pesanan Ditutup ({{ $order->orderStatusLabel() }})</h3>
                        <p class="mt-1 text-xs text-red-700">Alasan: {{ $order->cancellation_reason ?? '-' }}</p>
                        <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" class="mt-3"
                            data-swal-confirm="Yakin ingin menghapus arsip pesanan {{ $order->order_number }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-kelana-outline w-full border-red-300 bg-white text-xs text-red-700 hover:bg-red-100">
                                Hapus Arsip Pesanan
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

