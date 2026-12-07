@extends('layouts.app')

@section('title', 'Cara Pemesanan — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-5 sm:px-6 sm:py-10">
        @include('partials.breadcrumb', ['items' => ['Cara Pemesanan' => null]])

        <div class="kelana-card shadow-xs">
            <div class="bg-[#593822] px-5 py-5 text-white sm:px-8 sm:py-6">
                <span class="inline-block rounded-full bg-white/15 px-3 py-0.5 text-[10px] font-bold tracking-wider text-[#f7ebd5] uppercase">
                    Panduan Pelanggan
                </span>
                <h1 class="mt-2 font-serif text-xl font-bold sm:text-3xl">Cara Pemesanan</h1>
                <p class="mt-1 text-xs text-[#f7ebd5]/90 sm:text-sm">Ikuti langkah praktis berikut untuk memesan melalui website Brownies Kelana.</p>
            </div>

            <div class="p-4 sm:p-8">
                <div class="grid gap-3.5 sm:grid-cols-2 sm:gap-4">
                    @php
                        $steps = [
                            ['Pilih produk dan varian', 'Buka katalog, pilih produk yang kamu sukai, lalu tentukan varian (seperti Reguler atau Premium) dan jumlahnya. Harga mengikuti varian yang dipilih.'],
                            ['Periksa keranjang', 'Tambahkan produk ke keranjang. Gunakan tanda centang untuk memilih item yang ingin di-checkout, isi catatan pesanan, lalu klik Lanjut Checkout.'],
                            ['Lengkapi checkout', 'Isi data pemesan dan penerima. Untuk pengiriman, isi alamat tujuan, patokan rumah, atau link Google Maps. Atau pilih Ambil sendiri (pick-up) gratis ongkir.'],
                            ['Tentukan jadwal H-'.$storeSetting->preorder_min_days, 'Pemesanan menerapkan sistem Pre-order minimal H-'.$storeSetting->preorder_min_days.'. Pilih tanggal operasional yang tersedia dan slot jam pengiriman. Kuota maksimal '.$storeSetting->daily_quota.' pesanan per hari.'],
                            ['Selesaikan pembayaran QRIS Midtrans', 'Periksa ringkasan checkout, lalu scan kode QRIS resmi dari Midtrans melalui aplikasi mobile banking atau e-wallet dalam '.$storeSetting->payment_timeout_minutes.' menit. Pembayaran terkonfirmasi otomatis tanpa perlu unggah bukti manual.'],
                            ['Pantau pesanan', 'Buka Dashboard untuk melihat progres pesanan (Menunggu Pembayaran -> Diproses -> Dikemas -> Dikirim/Siap Diambil), detail kurir, dan notifikasi. Saat pickup, tunjukkan nomor pesanan kepada petugas.'],
                        ];
                    @endphp

                    @foreach($steps as $idx => [$heading, $desc])
                        <div class="flex gap-3 rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4 transition hover:border-[#a67251]/60 hover:shadow-xs">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#593822] text-xs font-bold text-white">
                                {{ $idx + 1 }}
                            </span>
                            <div>
                                <h2 class="text-xs font-bold text-[#52311a] sm:text-sm">{{ $heading }}</h2>
                                <p class="mt-1 text-[11px] leading-relaxed text-[#5e524a] sm:text-xs">{{ $desc }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-5 flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 sm:mt-6 sm:p-4">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-200/80 text-[11px] font-bold text-amber-900">i</span>
                    <p><strong>Catatan Operasional:</strong> {{ $storeSetting->operatingHoursSummary() }}. Tanggal tutup dan tanggal penuh tidak dapat dipilih sebagai jadwal pesanan.</p>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ route('products.index') }}" class="btn-kelana-primary rounded-full text-xs">Jelajahi Produk &rarr;</a>
                    <a href="{{ route('shipping.info') }}" class="btn-kelana-outline rounded-full text-xs">Info Pengiriman &amp; Pickup</a>
                </div>
            </div>
        </div>
    </section>
@endsection

