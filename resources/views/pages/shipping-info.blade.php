@extends('layouts.app')

@section('title', 'Pengiriman dan Pengambilan — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-5 sm:px-6 sm:py-10">
        @include('partials.breadcrumb', ['items' => ['Pengiriman & Pengambilan' => null]])

        <div class="kelana-card shadow-xs">
            <div class="bg-[#593822] px-5 py-5 text-white sm:px-8 sm:py-6">
                <span class="inline-block rounded-full bg-white/15 px-3 py-0.5 text-[10px] font-bold tracking-wider text-[#f7ebd5] uppercase">
                    Layanan Penerimaan
                </span>
                <h1 class="mt-2 font-serif text-xl font-bold sm:text-3xl">Pengiriman dan Pengambilan</h1>
                <p class="mt-1 text-xs text-[#f7ebd5]/90 sm:text-sm">Pilih metode penerimaan yang sesuai saat checkout. Periksa lokasi dan jadwal sebelum menyelesaikan pembayaran.</p>
            </div>

            <div class="space-y-6 p-4 sm:space-y-8 sm:p-8">
                <div class="grid gap-4 sm:grid-cols-2 sm:gap-6">
                    <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4 sm:p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#593822] text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                </svg>
                            </span>
                            <h2 class="text-sm font-semibold text-[#52311a] sm:text-base">Pengiriman ke Alamat</h2>
                        </div>
                        <p class="mt-2.5 text-xs leading-relaxed text-[#5e524a]">
                            Lengkapi nama dan nomor telepon penerima, alamat tujuan, titik koordinat peta agar kurir mudah menemukan alamat, serta detail patokan rumah.
                        </p>
                        <p class="mt-2 rounded-xl bg-white px-3 py-2 text-xs text-[#593822] border border-[#efe2ce]">
                            Tarif aktif saat ini:
                            @if($storeSetting->shipping_method === 'flat')
                                <strong>Ongkir Flat Rp {{ number_format($storeSetting->flat_shipping_fee, 0, ',', '.') }}</strong>.
                            @elseif($storeSetting->shipping_method === 'zone')
                                <strong>Tarif Zona Wilayah</strong> (dihitung otomatis saat memilih zona di checkout).
                            @else
                                <strong>Tarif Jarak (Rp {{ number_format($storeSetting->distance_base_fee, 0, ',', '.') }} untuk {{ (float) $storeSetting->distance_base_km }} km pertama + Rp {{ number_format($storeSetting->distance_per_km_fee, 0, ',', '.') }}/km, maks {{ (float) $storeSetting->distance_max_km }} km)</strong>.
                            @endif
                        </p>
                    </div>

                    <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4 sm:p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#a67251] text-white">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z" />
                                </svg>
                            </span>
                            <h2 class="text-sm font-semibold text-[#52311a] sm:text-base">Ambil Sendiri (Pick-up)</h2>
                        </div>
                        <p class="mt-2.5 text-xs leading-relaxed text-[#5e524a]">
                            Pengambilan langsung di titik resmi Brownies Kelana <strong class="text-emerald-700">bebas biaya ongkir (Rp 0)</strong>. Tunjukkan nomor pesanan kepada petugas saat pengambilan sesuai jadwal.
                        </p>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-semibold text-[#52311a] sm:text-base">Lokasi Pengambilan Resmi</h2>
                    <div class="mt-3 grid gap-3 sm:mt-4 sm:grid-cols-3 sm:gap-4">
                        @foreach($pickupLocations as $location)
                            <div class="flex flex-col justify-between rounded-2xl border border-[#e3d5c3] bg-[#f9eddd]/60 p-4">
                                <div>
                                    <h3 class="text-xs font-bold text-[#52311a] sm:text-sm">{{ $location->name }}</h3>
                                    <p class="mt-1 text-[11px] text-[#5e524a] sm:text-xs">{{ $location->address }}</p>
                                </div>
                                @if($location->maps_url)
                                    <a href="{{ $location->maps_url }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-[#52311a] hover:underline">
                                        <span>Lihat di Google Maps</span>
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-4 sm:p-5">
                    <h2 class="text-sm font-semibold text-[#52311a] sm:text-base">Jadwal dan Kuota Harian</h2>
                    <p class="mt-1 text-xs text-[#5e524a]">
                        Pre-order minimal H-{{ $storeSetting->preorder_min_days }} dengan kuota maksimal <strong>{{ $storeSetting->daily_quota }} pesanan/hari</strong>.
                        Jam operasional: {{ $storeSetting->operatingHoursSummary() }}.
                    </p>
                    @if($holidays->isNotEmpty())
                        <p class="mt-2 text-xs text-amber-800">
                            Hari libur terjadwal terdekat:
                            {{ $holidays->map(fn ($h) => $h->holiday_date->locale('id')->isoFormat('D MMM YYYY').' ('.$h->name.')')->implode(', ') }}.
                        </p>
                    @endif
                </div>

                @include('partials.customer-help-banner')
            </div>
        </div>
    </section>
@endsection

