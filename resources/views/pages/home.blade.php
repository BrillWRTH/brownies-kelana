@extends('layouts.app')

@section('title', 'Brownies Kelana — Dibuat Untuk Dinikmati')

@section('content')
    @php
        $store = $sharedStoreSetting ?? \App\Models\StoreSetting::current();
        $heroSlides = [
            [
                'image' => asset('images/kelana/hero-brownies.png'),
                'alt' => 'Brownies Panggang Signature Brownies Kelana',
                'badge' => $store->tagline,
                'title' => 'Hangatnya Brownies Panggang untuk Setiap Momen Spesial',
            ],
            [
                'image' => asset('images/kelana/prod-brookies-stack.png'),
                'alt' => 'Brookies Panggang Premium Kelana',
                'badge' => 'Fresh Baked H-1',
                'title' => 'Perpaduan Renyah Cookies & Fudgy Brownies Cokelat',
            ],
            [
                'image' => asset('images/kelana/prod-cheesecake.png'),
                'alt' => 'Basque Burnt Cheesecake Kelana',
                'badge' => 'Menu Favorit',
                'title' => 'Lembutnya Cream Cheese Premium dengan Karamel Eksotis',
            ],
        ];
    @endphp

    {{-- 1. Hero Banner Cokelat Tua dengan Carousel Brownies Panggang --}}
    <section class="relative bg-[#593822] pb-8 pt-4 text-white sm:pb-16 sm:pt-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div id="hero-carousel-container" class="relative overflow-hidden rounded-[1.25rem] sm:rounded-[1.5rem] bg-[#492d1a] shadow-lg">
                <div id="hero-slider-track" class="flex transition-transform duration-700 ease-in-out" style="transform: translateX(0%);">
                    @foreach($heroSlides as $slideIndex => $slide)
                        <div class="relative w-full shrink-0">
                            <img src="{{ $slide['image'] }}" alt="{{ $slide['alt'] }}"
                                class="h-44 w-full object-cover sm:h-[400px] md:h-[450px]">
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-[#28211c]/85 via-[#28211c]/35 to-transparent sm:h-40"></div>
                            <div class="absolute bottom-6 left-3.5 right-3.5 flex flex-col items-start justify-between gap-1.5 sm:bottom-6 sm:left-7 sm:right-7 sm:flex-row sm:items-end sm:gap-3">
                                <div>
                                    <span class="inline-block rounded-full bg-[#a67251]/95 px-2.5 py-0.5 text-[9px] sm:px-3.5 sm:py-1 sm:text-[11px] font-extrabold tracking-wide text-white uppercase shadow-xs">
                                        {{ $slide['badge'] }}
                                    </span>
                                    <h1 class="mt-1 max-w-lg text-sm font-bold leading-snug text-white drop-shadow sm:mt-2 sm:text-3xl">
                                        {{ $slide['title'] }}
                                    </h1>
                                </div>
                                <a href="{{ route('products.index') }}"
                                    class="inline-flex shrink-0 whitespace-nowrap items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[10px] font-bold text-[#593822] shadow-md transition hover:scale-105 hover:bg-[#fcf3e3] sm:gap-2 sm:px-5 sm:py-2.5 sm:text-xs">
                                    Pesan Sekarang &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Panah & Indikator Slide Carousel --}}
                <button type="button" id="hero-prev-btn" aria-label="Slide sebelumnya"
                    class="absolute left-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-[#28211c]/45 text-white backdrop-blur-xs transition hover:scale-110 hover:bg-[#28211c]/80 sm:left-5 sm:top-1/2 sm:h-10 sm:w-10 sm:-translate-y-1/2">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <button type="button" id="hero-next-btn" aria-label="Slide berikutnya"
                    class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full bg-[#28211c]/45 text-white backdrop-blur-xs transition hover:scale-110 hover:bg-[#28211c]/80 sm:right-5 sm:top-1/2 sm:h-10 sm:w-10 sm:-translate-y-1/2">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>

                <div id="hero-dots-container" class="absolute bottom-3 left-1/2 flex -translate-x-1/2 items-center gap-2 sm:bottom-4">
                    @foreach($heroSlides as $dotIndex => $slide)
                        <button type="button" data-hero-dot-index="{{ $dotIndex }}" aria-label="Slide {{ $dotIndex + 1 }}"
                            class="h-2.5 rounded-full transition-all duration-300 {{ $dotIndex === 0 ? 'w-8 bg-white' : 'w-2.5 bg-white/50 hover:bg-white/80' }}"></button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Bagian PRODUK KAMI (Kategori Produk Slider Interaktif + Menu Favorit Pelanggan) --}}
    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-14 lg:px-8">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end sm:gap-4">
            <div>
                <h2 class="font-serif text-lg font-bold text-[#2f2118] uppercase sm:text-3xl">PRODUK KAMI</h2>
                <p class="mt-0.5 text-xs text-[#5e4d3e] sm:mt-1 sm:text-sm">Temukan Rasa Yang Kamu Sukai</p>
                <div class="mt-2.5 sm:mt-4">
                    <a href="{{ route('products.index') }}"
                        class="inline-flex items-center gap-2 rounded-md bg-[#593822] px-3.5 py-1.5 text-[11px] font-bold text-white uppercase shadow-xs transition hover:bg-[#492d1a] sm:px-5 sm:py-2.5 sm:text-xs">
                        &rarr; Jelajahi Koleksi
                    </a>
                </div>
            </div>

            {{-- Tombol Navigasi Slider Kategori --}}
            <div class="flex items-center gap-2 self-start sm:self-end">
                <button type="button" id="cat-prev-btn" aria-label="Kategori sebelumnya"
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-[#8f6743]/40 bg-white text-[#593822] shadow-xs transition hover:bg-[#593822] hover:text-white sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <button type="button" id="cat-next-btn" aria-label="Kategori berikutnya"
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-[#8f6743]/40 bg-white text-[#593822] shadow-xs transition hover:bg-[#593822] hover:text-white sm:h-10 sm:w-10">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <hr class="my-4 border-[#8f6743]/50 sm:my-7">

        {{-- Slider Showcase Kategori (Bisa di-slide ke kanan/kiri untuk melihat seluruh varian kue) --}}
        <div id="category-slider-track" class="flex gap-2.5 overflow-x-auto scroll-smooth pb-2 no-scrollbar snap-x snap-mandatory sm:gap-5 sm:pb-4">
            @foreach($categories as $category)
                <a href="{{ route('products.index', ['kategori' => $category->slug]) }}"
                    class="group relative block w-32 shrink-0 snap-start overflow-hidden rounded-xl bg-[#a67251] p-2 pb-2.5 shadow-xs transition hover:-translate-y-1 hover:shadow-md sm:w-[300px] sm:p-4 sm:pb-6 md:w-[340px]">
                    <div class="relative aspect-4/3 overflow-hidden rounded-lg bg-[#593822] sm:aspect-square">
                        <img src="{{ asset($category->image ?: 'images/kelana/prod-brownies-panggang.png') }}"
                            alt="{{ $category->name }}" loading="lazy"
                            class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#28211c]/65 via-transparent to-[#28211c]/20"></div>
                        <div class="absolute left-2 top-1.5 text-[8px] font-bold tracking-wide text-white/90 uppercase sm:left-3 sm:top-2.5 sm:text-[10px]">
                            KELANA
                        </div>
                        <div class="absolute bottom-1.5 right-2 text-right sm:bottom-3 sm:right-3">
                            <h3 class="font-serif text-xs font-bold text-white drop-shadow sm:text-2xl">
                                {{ $category->name }}
                            </h3>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Pilihan Menu Favorit Pelanggan Siap Dipesan --}}
        @if($featuredProducts->isNotEmpty())
            <div class="mt-6 sm:mt-14">
                <div class="mb-3 flex items-center justify-between gap-3 sm:mb-6">
                    <h3 class="font-serif text-base font-bold text-[#593822] sm:text-xl">Menu Favorit Pelanggan</h3>
                    <a href="{{ route('products.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#8f6743] hover:text-[#593822]">Lihat semua &rarr;</a>
                </div>
                <div class="grid grid-cols-2 gap-2.5 sm:gap-6 lg:grid-cols-3">
                    @foreach($featuredProducts as $product)
                        <div data-product-card class="flex flex-col rounded-xl border border-[#efe2ce] bg-white p-2 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md sm:rounded-2xl sm:p-4">
                            <a href="{{ route('products.show', $product->slug) }}" class="relative block aspect-4/3 overflow-hidden rounded-lg bg-[#f7ebd5] sm:aspect-square sm:rounded-xl">
                                <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover transition duration-300 hover:scale-105">
                                @if(! $product->is_available)
                                    <span class="absolute left-1.5 top-1.5 rounded-full bg-red-600 px-2 py-0.5 text-[8px] font-bold text-white uppercase sm:left-3 sm:top-3 sm:px-3 sm:py-1 sm:text-[10px]">Habis</span>
                                @endif
                            </a>
                            <div class="mt-1.5 flex flex-1 flex-col sm:mt-3.5">
                                <a href="{{ route('products.show', $product->slug) }}" class="line-clamp-2 font-serif text-[11px] font-semibold leading-tight text-[#2f2118] hover:text-[#593822] sm:text-base">
                                    {{ $product->name }}
                                </a>
                                <p class="mt-1 hidden line-clamp-2 text-xs font-normal text-[#796b62] sm:block">{{ $product->description }}</p>
                                <div class="mt-auto flex items-center justify-between pt-1.5 sm:pt-4">
                                    <span class="text-[11px] font-bold text-[#2f2118] sm:text-sm sm:font-semibold">Rp {{ number_format($product->base_price, 0, ',', '.') }}</span>
                                    @if($product->is_available)
                                        <form method="POST" action="{{ route('cart.items.store') }}" data-ajax-cart-form data-fly-to-cart="1">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="product_variant_id" value="{{ $product->variants->first()?->id }}">
                                            <button type="submit" class="flex h-6 w-6 items-center justify-center rounded-full bg-[#a67251] text-xs font-bold text-white transition hover:bg-[#593822] sm:h-8 sm:w-8 sm:text-base" title="Tambah ke Keranjang">
                                                +
                                            </button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-[#efe2ce] px-2 py-0.5 text-[9px] font-bold text-[#796b62] sm:px-2.5 sm:py-1 sm:text-[10px]">Habis</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- 3. Bagian TERSEDIA DI K3MART --}}
    <section class="border-t border-[#8f6743]/40 py-6 sm:py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-2 sm:flex-wrap sm:gap-4">
                <div>
                    <div class="flex items-center gap-2 sm:gap-3">
                        <h2 class="font-serif text-base font-bold text-[#2f2118] uppercase sm:text-3xl">TERSEDIA DI K3MART</h2>
                        <img src="{{ asset('images/kelana/k3mart-badge.png') }}" alt="K3Mart" loading="lazy" class="h-5 w-auto object-contain sm:h-8">
                    </div>
                    <p class="mt-0.5 text-[11px] text-[#6f5a4a] sm:mt-1 sm:text-xs">Temukan favorit barumu di K3Mart Corner.</p>
                </div>
                <a href="{{ route('products.index', ['k3mart' => 1]) }}" class="shrink-0 whitespace-nowrap rounded-full border border-[#8f6743] bg-white px-3 py-1 text-[11px] font-bold text-[#593822] transition hover:bg-[#f7ebd5] sm:btn-kelana-outline sm:rounded-full sm:text-xs">
                    <span class="sm:hidden">Semua &rarr;</span>
                    <span class="hidden sm:inline">Lihat Produk K3Mart &rarr;</span>
                </a>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2 sm:mt-8 sm:gap-6">
                @foreach($k3martProducts as $k3Product)
                    <a href="{{ route('products.show', $k3Product->slug) }}"
                        class="group flex h-full flex-col overflow-hidden rounded-xl bg-[#a67251] p-1.5 text-white shadow-xs transition hover:-translate-y-1 hover:shadow-md sm:rounded-2xl sm:p-4">
                        <div class="relative aspect-square overflow-hidden rounded-lg bg-white sm:aspect-4/3 sm:rounded-xl">
                            <img src="{{ $k3Product->primaryImageUrl() }}" alt="{{ $k3Product->name }}" loading="lazy"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                            <img src="{{ asset('images/kelana/k3mart-badge.png') }}" alt="K3Mart" loading="lazy"
                                class="absolute left-1.5 top-1.5 h-4 w-4 rounded-full bg-white/95 object-contain p-0.5 shadow-xs sm:left-2.5 sm:top-2.5 sm:h-8 sm:w-8 sm:p-1">
                        </div>
                        <div class="flex flex-1 flex-col justify-between pt-1.5 pb-0.5 sm:pt-3.5 sm:pb-1">
                            <h3 class="line-clamp-2 font-serif text-[11px] font-semibold leading-tight sm:text-lg">{{ $k3Product->name }}</h3>
                            <p class="mt-1 text-[10px] text-[#f7ebd5] sm:text-xs">Rp {{ number_format($k3Product->base_price, 0, ',', '.') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>

            <p class="mt-3 text-center text-[10px] text-[#8f7968] sm:mt-6 sm:text-xs">Tersedia saat weekend saja</p>
        </div>
    </section>

    {{-- 4. Bagian Apa Kata Mereka ? (Testimoni Pelanggan - Auto-slider Interaktif Sesuai Point 9) --}}
    <section class="mx-auto max-w-6xl px-4 pb-8 pt-2 sm:px-6 sm:pb-16 sm:pt-6 lg:px-8">
        <div class="text-center">
            <div class="mx-auto mb-1.5 flex h-7 w-7 items-center justify-center text-[#593822] sm:mb-2 sm:h-9 sm:w-9">
                <svg class="h-6 w-6 sm:h-7 sm:w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
            </div>
            <h2 class="font-serif text-xl font-bold text-[#593822] sm:text-3xl">Apa Kata Mereka ?</h2>
            <p class="mx-auto mt-1.5 max-w-md text-[11px] leading-relaxed text-[#6f5a4a] sm:mt-2 sm:text-xs">
                Terima kasih untuk setiap cerita dan kepercayaan yang sudah diberikan kepada Brownies Kelana. Yuk simak beberapa ulasan dari pelanggan setia kami!
            </p>
        </div>

        @if($homeReviews->isNotEmpty())
            <div id="reviews-carousel-container" class="relative mt-5 sm:mt-10">
                {{-- Tombol Navigasi Kiri / Kanan Desktop (>= sm) --}}
                <button type="button" id="review-prev-btn" aria-label="Ulasan Sebelumnya"
                    class="hidden sm:flex absolute -left-5 top-1/2 z-10 h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white/95 text-[#593822] shadow-md transition hover:scale-105 hover:bg-[#593822] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                    </svg>
                </button>
                <button type="button" id="review-next-btn" aria-label="Ulasan Berikutnya"
                    class="hidden sm:flex absolute -right-5 top-1/2 z-10 h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white/95 text-[#593822] shadow-md transition hover:scale-105 hover:bg-[#593822] hover:text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                    </svg>
                </button>

                {{-- Track Slider Horizontal dengan Tinggi Kartu Seragam --}}
                <div id="reviews-slider-track"
                    class="flex items-stretch gap-3 overflow-x-auto scroll-smooth pb-2 pt-1 snap-x snap-mandatory [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden sm:gap-6 sm:px-2 sm:pb-4">
                    @foreach($homeReviews as $index => $review)
                        <article class="review-slide-card flex w-[78%] shrink-0 snap-start flex-col rounded-xl border border-[#593822]/35 bg-white p-3 shadow-xs transition hover:shadow-md sm:w-[calc(50%-12px)] sm:rounded-2xl sm:p-5 md:w-[calc(33.333%-16px)]">
                            <div class="shrink-0 overflow-hidden rounded-lg border border-[#efe2ce] bg-[#fcf8f2] sm:rounded-xl">
                                <img src="{{ asset('images/kelana/testimonial-ig.png') }}" alt="Testimoni Pelanggan Brownies Kelana" loading="lazy"
                                    class="h-32 w-full object-contain p-1 sm:h-52">
                            </div>

                            <div class="mt-2 flex shrink-0 justify-center gap-0.5 text-[#d4ad37] sm:mt-3.5 sm:gap-1">
                                @for($star = 1; $star <= 5; $star++)
                                    <span class="text-sm leading-none sm:text-lg">{{ $star <= $review->rating ? '★' : '☆' }}</span>
                                @endfor
                            </div>

                            <p class="mt-2 flex-1 text-center text-[11px] leading-relaxed text-[#2f2118] sm:mt-3 sm:text-xs">
                                “{{ $review->comment }}”
                            </p>

                            <div class="mt-auto shrink-0 pt-2.5 sm:pt-3">
                                <div class="border-t border-[#efe2ce] pt-2 text-center sm:pt-2.5">
                                    <p class="text-[11px] font-bold text-[#593822]">{{ $review->user?->name ?? 'Pelanggan Kelana' }}</p>
                                    <p class="text-[10px] text-[#8f6743]">{{ $review->product?->name ?? 'Produk Brownies Kelana' }}</p>
                                </div>

                                @if($review->admin_reply)
                                    <div class="mt-2 line-clamp-2 rounded-lg bg-[#f7ebd5] p-2 text-[10px] text-[#593822] sm:mt-2.5 sm:line-clamp-none sm:p-2.5 sm:text-[11px]">
                                        <span class="font-bold">Balasan Brownies Kelana:</span> {{ $review->admin_reply }}
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Indikator Dots + Panah Mobile Bawah (Bebas Overlap Teks) --}}
                <div class="mt-4 flex items-center justify-center gap-3 sm:mt-6 sm:gap-2">
                    <button type="button" data-review-prev aria-label="Ulasan Sebelumnya"
                        class="flex h-7 w-7 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white text-[#593822] shadow-2xs transition hover:bg-[#593822] hover:text-white sm:hidden">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                        </svg>
                    </button>

                    <div class="flex items-center justify-center gap-2">
                        @foreach($homeReviews as $index => $review)
                            <button type="button" data-review-dot-index="{{ $index }}" aria-label="Beralih ke ulasan {{ $index + 1 }}"
                                class="{{ $index === 0 ? 'h-2.5 w-7 rounded-full bg-[#593822]' : 'h-2.5 w-2.5 rounded-full border border-[#593822] bg-transparent' }} transition-all duration-300 hover:bg-[#593822]/40"></button>
                        @endforeach
                    </div>

                    <button type="button" data-review-next aria-label="Ulasan Berikutnya"
                        class="flex h-7 w-7 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white text-[#593822] shadow-2xs transition hover:bg-[#593822] hover:text-white sm:hidden">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                        </svg>
                    </button>
                </div>
            </div>
        @else
            <div class="mt-10 rounded-2xl border border-[#8f6743]/40 bg-[#f7ebd5] p-8 text-center">
                <p class="text-sm font-semibold text-[#593822]">Jadilah yang pertama berbagi cerita manis tentang Brownies Kelana!</p>
            </div>
        @endif
    </section>
@endsection
