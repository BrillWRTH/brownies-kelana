@extends('layouts.app')

@section('title', 'Syarat dan Ketentuan — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-5 sm:px-6 sm:py-10">
        @include('partials.breadcrumb', ['items' => ['Syarat & Ketentuan' => null]])

        <div class="kelana-card shadow-xs">
            <div class="bg-[#593822] px-5 py-5 text-white sm:px-8 sm:py-6">
                <span class="inline-block rounded-full bg-white/15 px-3 py-0.5 text-[10px] font-bold tracking-wider text-[#f7ebd5] uppercase">Ketentuan Layanan</span>
                <h1 class="mt-2 font-serif text-xl font-bold sm:text-3xl">Syarat dan Ketentuan</h1>
                <p class="mt-1 text-xs text-[#f7ebd5]/90">Ketentuan pemesanan resmi melalui website {{ $storeSetting->store_name }}.</p>
            </div>

            <div class="space-y-3.5 p-4 text-xs leading-relaxed text-[#5e524a] sm:p-8">
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">1</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Pemesanan melalui Website</h2>
                    </div>
                    <p class="mt-2">Pilih produk, varian, dan jumlah, lalu periksa harga serta catatan pada keranjang. Pastikan data pemesan, penerima, dan lokasi tujuan pada halaman checkout sudah benar sebelum melanjutkan pembayaran.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">2</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Sistem Pre-order, Kuota &amp; Jadwal</h2>
                    </div>
                    <p class="mt-2">Pemesanan menggunakan sistem pre-order minimal H-{{ $storeSetting->preorder_min_days }} dengan kuota maksimal {{ $storeSetting->daily_quota }} pesanan per hari. Hari operasional: {{ $storeSetting->operatingHoursSummary() }}. Tanggal tutup dan tanggal penuh tidak dapat dipilih sebagai jadwal.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">3</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Pengiriman dan Pengambilan</h2>
                    </div>
                    <p class="mt-2">Pelanggan dapat memilih pengiriman ke alamat (dengan perhitungan ongkos kirim sesuai pengaturan toko aktif) atau ambil sendiri (pick-up) gratis ongkir di titik lokasi resmi kami dengan menunjukkan nomor pesanan.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">4</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Pembayaran QRIS &amp; Verifikasi Manual</h2>
                    </div>
                    <p class="mt-2">Pembayaran dilakukan melalui QRIS resmi Brownies Kelana (NMID: ID1025429266147) dan bukti pembayaran wajib dilampirkan dalam batas waktu {{ $storeSetting->payment_timeout_minutes }} menit sejak pesanan dibuat. Verifikasi pembayaran dilakukan secara manual oleh Admin Brownies Kelana sebelum pesanan masuk antrean produksi.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">5</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Pembatalan sebelum Diproses</h2>
                    </div>
                    <p class="mt-2">Pelanggan dapat membatalkan pesanan langsung melalui halaman Detail Pesanan selama status masih Menunggu Pembayaran (belum diproses). Untuk pesanan yang sudah diproses, hubungi WhatsApp CS {{ $storeSetting->whatsapp_number }}.</p>
                </div>
            </div>
        </div>
    </section>
@endsection

