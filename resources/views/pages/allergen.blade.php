@extends('layouts.app')

@section('title', 'Informasi Alergen — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-5 sm:px-6 sm:py-10">
        @include('partials.breadcrumb', ['items' => ['Informasi Alergen' => null]])

        <div class="kelana-card shadow-xs">
            <div class="bg-[#593822] px-5 py-5 text-white sm:px-8 sm:py-6">
                <span class="inline-block rounded-full bg-white/15 px-3 py-0.5 text-[10px] font-bold tracking-wider text-[#f7ebd5] uppercase">Keamanan Pangan</span>
                <h1 class="mt-2 font-serif text-xl font-bold sm:text-3xl">Informasi Alergen</h1>
                <p class="mt-1 text-xs text-[#f7ebd5]/90 sm:text-sm">
                    Dapur Brownies Kelana memproduksi aneka kue panggang dan kudapan menggunakan bahan utama telur, produk olahan susu, tepung terigu (gluten), cokelat, serta kacang-kacangan pada varian tertentu.
                </p>
            </div>

            <div class="p-4 sm:p-8">
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900 sm:p-4">
                    <strong>Penting:</strong> Semua produk dibuat dalam lingkungan dapur yang sama. Pelanggan dengan alergi berat terhadap susu, telur, gluten, kacang, atau makanan laut disarankan berkonsultasi terlebih dahulu via WhatsApp CS sebelum melakukan pemesanan.
                </div>

                {{-- Kartu Mobile (< sm) agar informasi alergen mudah dibaca tanpa scroll horizontal --}}
                <div class="mt-4 space-y-2.5 sm:hidden">
                    @foreach($products as $product)
                        <div class="rounded-2xl border border-[#e3d5c3] bg-[#fdfbf6] p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('products.show', $product->slug) }}" class="text-xs font-bold text-[#28211c] hover:text-[#52311a] hover:underline">
                                    {{ $product->name }}
                                </a>
                                <span class="shrink-0 rounded-full bg-[#f9eddd] px-2 py-0.5 text-[10px] font-bold text-[#52311a]">
                                    {{ $product->category?->name ?? '-' }}
                                </span>
                            </div>
                            <p class="mt-1.5 text-[11px] leading-relaxed text-[#5e524a]">
                                <span class="font-semibold text-[#796b62]">Alergen:</span> {{ $product->allergen_info ?: 'Telur, susu, tepung gandum (gluten)' }}
                            </p>
                        </div>
                    @endforeach
                </div>

                {{-- Tabel Desktop & Tablet (>= sm) --}}
                <div class="mt-6 hidden overflow-x-auto rounded-2xl border border-[#e3d5c3] sm:block">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#f9eddd] text-[#52311a] uppercase">
                            <tr>
                                <th class="px-4 py-3 font-bold">Produk</th>
                                <th class="px-4 py-3 font-bold">Kategori</th>
                                <th class="px-4 py-3 font-bold">Kandungan Alergen Utama</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f2e4cd]">
                            @foreach($products as $product)
                                <tr class="hover:bg-[#fdfbf6]">
                                    <td class="px-4 py-3 font-bold text-[#28211c]">
                                        <a href="{{ route('products.show', $product->slug) }}" class="hover:text-[#52311a] hover:underline">{{ $product->name }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-[#796b62]">{{ $product->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-[#5e524a]">{{ $product->allergen_info ?: 'Telur, susu, tepung gandum (gluten)' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

