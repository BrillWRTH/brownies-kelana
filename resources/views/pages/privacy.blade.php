@extends('layouts.app')

@section('title', 'Kebijakan Privasi — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-5 sm:px-6 sm:py-10">
        @include('partials.breadcrumb', ['items' => ['Kebijakan Privasi' => null]])

        <div class="kelana-card shadow-xs">
            <div class="bg-[#593822] px-5 py-5 text-white sm:px-8 sm:py-6">
                <span class="inline-block rounded-full bg-white/15 px-3 py-0.5 text-[10px] font-bold tracking-wider text-[#f7ebd5] uppercase">Dokumen Resmi</span>
                <h1 class="mt-2 font-serif text-xl font-bold sm:text-3xl">Kebijakan Privasi</h1>
                <p class="mt-1 text-xs text-[#f7ebd5]/90">Dokumen ini menjelaskan pengelolaan data pelanggan pada layanan website resmi {{ $storeSetting->store_name }}.</p>
            </div>

            <div class="grid gap-3.5 p-4 text-xs leading-relaxed text-[#5e524a] sm:grid-cols-2 sm:gap-4 sm:p-8">
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">1</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Data yang Digunakan</h2>
                    </div>
                    <p class="mt-2">Data yang kamu berikan meliputi nama, email, nomor telepon/WhatsApp, alamat pengiriman beserta titik peta, informasi penerima, catatan khusus, dan riwayat pesanan.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">2</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Tujuan Penggunaan</h2>
                    </div>
                    <p class="mt-2">Data digunakan untuk mengelola akun pelanggan, memproses pemesanan H-1, menghitung estimasi ongkos kirim, mengatur pengantaran atau pengambilan, serta mengirimkan pembaruan status pesanan di dashboard.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">3</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Pembayaran QRIS via Midtrans</h2>
                    </div>
                    <p class="mt-2">Pembayaran pada website diproses secara resmi melalui <strong>QRIS Midtrans</strong> yang mendukung seluruh aplikasi bank dan e-wallet berlogo QRIS. Data transaksi diproses secara terenkripsi untuk keperluan verifikasi otomatis pesanan.</p>
                </div>
                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#593822] text-[11px] font-bold text-white">4</span>
                        <h2 class="text-sm font-semibold text-[#52311a]">Akses &amp; Kontak Pembaruan Data</h2>
                    </div>
                    <p class="mt-2">Kamu dapat memperbarui data akun pada halaman Profil Saya atau menghubungi {{ $storeSetting->email }} / WhatsApp CS {{ $storeSetting->whatsapp_number }} untuk pertanyaan maupun koreksi data.</p>
                </div>
            </div>
        </div>
    </section>
@endsection

