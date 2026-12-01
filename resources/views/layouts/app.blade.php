<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Brownies Kelana — Dibuat Untuk Dinikmati')</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-[#fcf3e3] text-[#2f2118] antialiased">
    @php
        $store = $sharedStoreSetting ?? \App\Models\StoreSetting::current();
        $cart = $sharedCart ?? null;
        $cartCount = $cart ? $cart->totalQuantity() : 0;
        $recentNotifications = $sharedCustomerNotifications ?? collect();
        $unreadNotifCount = $sharedCustomerUnreadCount ?? 0;
    @endphp

    {{-- Navigasi Utama Pelanggan sesuai UI/UX Brownies Kelana --}}
    <header class="sticky top-0 z-40 bg-[#fcf3e3]/95 backdrop-blur-sm">
        <div class="relative">
            {{-- Ornamen Pita Sudut Cokelat-Emas di Kiri Atas sesuai Figma (hanya di baris utama agar tidak menutupi navigasi mobile) --}}
            <div class="pointer-events-none absolute left-0 top-0 bottom-0 h-full w-[52px] overflow-hidden sm:w-[115px]">
                <svg viewBox="0 0 118 148" preserveAspectRatio="none" fill="none" class="h-full w-full">
                    <polygon points="0,0 105,0 56,56" fill="#d4c7b5" />
                    <polygon points="105,0 118,0 118,118 56,56" fill="#b18a50" />
                    <polygon points="0,0 56,56 118,118 118,148 0,148" fill="#4a2e1b" />
                </svg>
            </div>

            <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 pt-3 pb-3.5 sm:px-6 sm:pt-4 sm:pb-7 lg:px-8 lg:pb-8">
                {{-- Logo Circular + Wordmark --}}
                <a href="{{ route('home') }}" class="group relative z-10 flex min-w-0 items-center gap-1.5 pl-6 sm:gap-3 sm:pl-16">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-[#a4804f] bg-white p-0.5 shadow-sm transition group-hover:scale-105 sm:h-11 sm:w-11">
                        <img src="{{ asset('images/kelana/logo-kelana.png') }}" alt="Logo Brownies Kelana" class="h-full w-full rounded-full object-cover">
                    </div>
                    <span class="truncate text-sm font-bold tracking-tight text-[#4a2e1b] transition group-hover:text-[#311c10] min-[380px]:text-base sm:text-2xl">
                        {{ $store->store_name }}
                    </span>
                </a>

            {{-- Menu Navigasi Tengah Desktop --}}
            <nav class="hidden items-center gap-9 text-[13px] font-bold uppercase tracking-wider md:flex">
                <a href="{{ route('home') }}"
                    class="relative py-1 transition {{ request()->routeIs('home') ? 'text-[#4a2e1b] font-bold after:absolute after:bottom-0 after:left-0 after:right-0 after:h-0.5 after:bg-[#8f5e40]' : 'text-[#593822] hover:text-[#4a2e1b]' }}">
                    Home
                </a>
                <a href="{{ route('products.index') }}"
                    class="relative py-1 transition {{ request()->routeIs('products.*') ? 'text-[#4a2e1b] font-bold after:absolute after:bottom-0 after:left-0 after:right-0 after:h-0.5 after:bg-[#8f5e40]' : 'text-[#593822] hover:text-[#4a2e1b]' }}">
                    Produk
                </a>
                <a href="{{ route('about') }}"
                    class="relative py-1 transition {{ request()->routeIs('about') ? 'text-[#4a2e1b] font-bold after:absolute after:bottom-0 after:left-0 after:right-0 after:h-0.5 after:bg-[#8f5e40]' : 'text-[#593822] hover:text-[#4a2e1b]' }}">
                    Tentang Kami
                </a>
            </nav>

            {{-- Aksi Kanan: Autentikasi, Keranjang & Lonceng Notifikasi --}}
            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-[#593822] px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-[#492d1a]">
                            Panel Admin
                        </a>
                    @else
                        {{-- Tombol Keranjang (Slide-over Drawer) --}}
                        <button type="button" data-open-cart-drawer
                            class="relative flex h-8 w-8 items-center justify-center rounded-xl border border-[#dfcfb9] bg-[#f7ebd5]/80 text-[#593822] transition hover:bg-[#efe2ce] sm:h-9 sm:w-9"
                            aria-label="Buka Keranjang Belanja">
                            <svg class="h-[17px] w-[17px] sm:h-[18px] sm:w-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 2.3c-.4.4-.1 1.2.5 1.2H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span data-cart-badge-count
                                class="{{ $cartCount > 0 ? '' : 'hidden' }} absolute -right-1.5 -top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#593822] px-1 text-[10px] font-bold text-white">
                                {{ $cartCount }}
                            </span>
                        </button>

                        {{-- Popover Notifikasi Lonceng Pelanggan --}}
                        <div class="relative">
                            <button type="button" data-dropdown-toggle="customer-notif-popover"
                                class="relative flex h-8 w-8 items-center justify-center rounded-xl border border-[#dfcfb9] bg-[#f7ebd5]/80 text-[#593822] transition hover:bg-[#efe2ce] sm:h-9 sm:w-9"
                                aria-label="Notifikasi Pelanggan">
                                <svg class="h-[17px] w-[17px] sm:h-[18px] sm:w-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                <span data-customer-notif-badge
                                    class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }} absolute -right-1.5 -top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                                    {{ $unreadNotifCount > 9 ? '9+' : $unreadNotifCount }}
                                </span>
                            </button>

                            <div id="customer-notif-popover" data-dropdown-menu class="hidden fixed inset-x-3 top-16 z-50 rounded-2xl border border-[#e3d5c3] bg-white p-3.5 shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80">
                                <div class="mb-2 flex items-center justify-between border-b border-[#f0e5d6] pb-2">
                                    <span class="text-xs font-bold text-[#593822]">Notifikasi Terbaru</span>
                                    <div data-notif-read-all-wrapper class="{{ $unreadNotifCount > 0 ? '' : 'hidden' }}">
                                        <form method="POST" action="{{ route('notifications.read-all') }}" data-ajax-notif-read-all>
                                            @csrf
                                            <button type="submit" class="text-[11px] font-bold text-[#936b49] hover:text-[#593822]">Tandai semua dibaca</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="space-y-2" data-notif-list>
                                    @forelse($recentNotifications as $notif)
                                        <form method="POST" action="{{ route('notifications.read', $notif) }}" data-ajax-notif-read data-notif-id="{{ $notif->id }}">
                                            @csrf
                                            <button type="submit" data-notif-card
                                                class="w-full rounded-xl p-2.5 text-left transition {{ $notif->read_at ? 'bg-[#fcf3e3]/60 hover:bg-[#f7ebd5]' : 'bg-[#f7ebd5] hover:bg-[#efe2ce]' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-[#593822]">{{ $notif->title }}</span>
                                                    <span class="text-[10px] text-[#8d7d70]">{{ $notif->created_at->diffForHumans() }}</span>
                                                </div>
                                                <p class="mt-0.5 line-clamp-2 text-[11px] text-[#5e524a]">{{ $notif->message }}</p>
                                            </button>
                                        </form>
                                    @empty
                                        <p class="py-4 text-center text-xs text-[#8d7d70]">Belum ada notifikasi pesanan.</p>
                                    @endforelse
                                </div>
                                <a href="{{ route('notifications.index') }}" class="mt-2 block rounded-lg bg-[#f7ebd5] py-1.5 text-center text-xs font-bold text-[#593822] hover:bg-[#efe2ce]">
                                    Lihat Semua Notifikasi
                                </a>
                            </div>
                        </div>

                        {{-- Dropdown Profil Cepat Pelanggan --}}
                        <div class="relative">
                            <button type="button" data-dropdown-toggle="customer-user-menu"
                                class="flex items-center gap-2 rounded-full border border-[#dfcfb9] bg-[#efe2ce] p-1 text-xs font-bold text-[#593822] transition hover:bg-[#e5d2b5] sm:py-1 sm:pl-1.5 sm:pr-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#593822] text-[10px] font-bold text-white sm:h-7 sm:w-7 sm:text-[11px]">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </span>
                                <span class="hidden max-w-[100px] truncate sm:inline">{{ explode(' ', auth()->user()->name)[0] }}</span>
                            </button>

                            <div id="customer-user-menu" data-dropdown-menu class="hidden absolute right-0 mt-2 w-56 rounded-2xl border border-[#e3d5c3] bg-white p-2 shadow-xl">
                                <div class="border-b border-[#f0e5d6] px-3 py-2">
                                    <p class="truncate text-xs font-bold text-[#2f2118]">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-[11px] text-[#8d7d70]">{{ auth()->user()->email }}</p>
                                </div>
                                <a href="{{ route('dashboard') }}" class="mt-1 block rounded-lg px-3 py-2 text-xs font-medium text-[#2f2118] hover:bg-[#f7ebd5]">Dashboard Pesanan</a>
                                <a href="{{ route('notifications.index') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[#2f2118] hover:bg-[#f7ebd5]">Notifikasi</a>
                                <a href="{{ route('profile.show') }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-[#2f2118] hover:bg-[#f7ebd5]">Profil Saya</a>
                                <button type="button" data-open-modal="customer-logout-modal" class="mt-1 w-full rounded-lg px-3 py-2 text-left text-xs font-bold text-red-700 hover:bg-red-50">
                                    Keluar
                                </button>
                            </div>
                        </div>
                    @endif
                @else
                    {{-- Pill Masuk/Daftar + Ikon Keranjang & Notifikasi sesuai UI/UX --}}
                    <a href="{{ route('login') }}"
                        class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border border-[#dfcfb9] bg-[#efe2ce] px-2.5 py-1.5 text-[11px] font-bold text-[#593822] transition hover:bg-[#e5d2b5] sm:px-3.5 sm:py-2 sm:text-xs">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                        </svg>
                        <span><span class="min-[380px]:hidden">Masuk</span><span class="hidden min-[380px]:inline">Masuk/Daftar</span></span>
                    </a>

                    <button type="button" data-open-cart-drawer
                        class="relative flex h-9 w-9 items-center justify-center rounded-xl border border-[#dfcfb9] bg-[#f7ebd5]/80 text-[#593822] transition hover:bg-[#efe2ce]"
                        aria-label="Buka Keranjang Belanja">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 2.3c-.4.4-.1 1.2.5 1.2H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span data-cart-badge-count
                            class="{{ $cartCount > 0 ? '' : 'hidden' }} absolute -right-1.5 -top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#593822] px-1 text-[10px] font-bold text-white">
                            {{ $cartCount }}
                        </span>
                    </button>

                    <a href="{{ route('login') }}"
                        class="hidden h-9 w-9 items-center justify-center rounded-xl border border-[#dfcfb9] bg-[#f7ebd5]/80 text-[#593822] transition hover:bg-[#efe2ce] sm:flex"
                        aria-label="Notifikasi Pesanan" title="Masuk untuk melihat notifikasi">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </a>
                @endauth
            </div>
            </div>
        </div>

        {{-- Navigasi Mobile Sederhana --}}
        <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 border-t border-[#e9d9c2] bg-[#f7ebd5] px-3 py-2 text-[11px] font-semibold uppercase md:hidden">
            @if(auth()->check() && auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="font-bold text-[#593822]">Panel Admin</a>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'text-[#593822]' : 'text-[#6f5d50]' }}">Katalog</a>
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'text-[#593822]' : 'text-[#6f5d50]' }}">Tentang Kami</a>
            @else
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-[#593822]' : 'text-[#6f5d50]' }}">Home</a>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'text-[#593822]' : 'text-[#6f5d50]' }}">Produk</a>
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'text-[#593822]' : 'text-[#6f5d50]' }}">Tentang Kami</a>
                <a href="{{ route('cart.index') }}" class="text-[#6f5d50]">Keranjang</a>
            @endif
        </div>
    </header>

    {{-- Notifikasi Pop-up SweetAlert Pojok Kanan Atas --}}
    @include('partials.sweetalert')

    {{-- Konten Utama Halaman --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer Brand Brownies Kelana dengan Kurva Gelombang Cocoa Melengkung Sesuai Figma --}}
    <footer class="relative mt-12 text-[#f7ebd5] sm:mt-16">
        <div class="overflow-hidden leading-none text-[#593822]">
            <svg viewBox="0 0 1440 120" preserveAspectRatio="none" class="block h-12 w-full sm:h-16 lg:h-20 text-[#593822]">
                <path fill="currentColor" d="M0,50 C320,115 540,110 780,50 C1020,-10 1240,10 1440,60 L1440,120 L0,120 Z"></path>
            </svg>
        </div>

        <div class="bg-[#593822] pb-6 pt-2">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 md:grid-cols-4 lg:gap-8 lg:px-8">
                <div>
                    <h3 class="font-serif text-lg font-bold text-white">{{ $store->store_name }}</h3>
                    <p class="text-[9px] font-semibold tracking-wide text-[#e8decb] uppercase">{{ $store->tagline }}</p>
                    <p class="mt-2 text-xs leading-relaxed text-[#e8decb]/90">
                        Kelezatan yang mengajakmu berhenti sejenak. Untuk diri sendiri, untuk berbagi, untuk momen yang berarti.
                    </p>
                    <div class="mt-3.5 flex items-center gap-2.5">
                        <a href="{{ $store->phoneUrl() }}"
                            aria-label="Telepon Brownies Kelana"
                            title="Hubungi Brownies Kelana: {{ $store->whatsapp_number }}"
                            class="flex h-8 w-8 items-center justify-center rounded-full border border-[#c7a26d]/60 text-[#f7ebd5] transition hover:bg-[#a4804f] hover:text-white">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </a>
                        <a href="mailto:{{ $store->email }}"
                            aria-label="Email Brownies Kelana"
                            title="Kirim email: {{ $store->email }}"
                            class="flex h-8 w-8 items-center justify-center rounded-full border border-[#c7a26d]/60 text-[#f7ebd5] transition hover:bg-[#a4804f] hover:text-white">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <div>
                    <h4 class="text-[11px] font-semibold text-white uppercase">Jelajahi Kelana</h4>
                    <ul class="mt-2.5 space-y-1.5 text-xs text-[#e8decb]/90">
                        <li><a href="{{ route('about') }}" class="hover:text-white">Tentang kami</a></li>
                        <li><a href="{{ route('products.index') }}" class="hover:text-white">Koleksi kue &amp; jajanan terkini</a></li>
                        <li><a href="{{ route('products.index', ['k3mart' => 1]) }}" class="hover:text-white">K3Mart Corner</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-[11px] font-semibold text-white uppercase">Bantuan Pesanan</h4>
                    <ul class="mt-2.5 space-y-1.5 text-xs text-[#e8decb]/90">
                        <li><a href="{{ route('orders.guide') }}" class="hover:text-white">Cara pemesanan</a></li>
                        <li><a href="{{ route('shipping.info') }}" class="hover:text-white">Pengiriman &amp; pengambilan</a></li>
                        <li><a href="{{ route('allergen.info') }}" class="hover:text-white">Informasi alergen</a></li>
                        <li><a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="hover:text-white">Akun saya</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-[11px] font-semibold text-white uppercase">Hubungi Kami</h4>
                    <ul class="mt-2.5 space-y-1.5 text-xs text-[#e8decb]/90">
                        <li>WhatsApp CS: {{ $store->whatsapp_number }}</li>
                        <li>Email: {{ $store->email }}</li>
                    </ul>
                    <a href="{{ $store->whatsappUrl('Halo Brownies Kelana, saya ingin bertanya mengenai produk & pemesanan.') }}" target="_blank" rel="noopener"
                        class="mt-3.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-white uppercase transition hover:text-[#e9dcc7]">
                        <span>Mulai Percakapan</span>
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="mx-auto mt-6 flex max-w-7xl flex-col items-center justify-between gap-2 border-t border-[#c7a26d]/35 px-4 pt-4 text-[11px] text-[#e8decb]/80 sm:flex-row sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} {{ $store->store_name }}. Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('privacy') }}" class="hover:text-white">Kebijakan privasi</a>
                    <span>&middot;</span>
                    <a href="{{ route('terms') }}" class="hover:text-white">Syarat &amp; ketentuan</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Slide-Over Cart Drawer (Global) sesuai UI/UX --}}
    <div id="kelana-cart-backdrop" class="hidden fixed inset-0 z-50 bg-black/45 backdrop-blur-[1px]"></div>
    <aside id="kelana-cart-drawer" data-auto-open="{{ session('open_cart_drawer') ? 'true' : 'false' }}"
        class="fixed right-0 top-0 z-50 flex h-full w-full max-w-md translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300">
        <div id="kelana-cart-drawer-body" class="flex h-full min-h-0 flex-col">
            @include('partials.cart-drawer-body', ['cart' => $cart])
        </div>
    </aside>

    {{-- Modal Konfirmasi Logout Pelanggan (dengan Maskot Brownies) --}}
    @auth
        @if(! auth()->user()->isAdmin())
            <div id="customer-logout-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl border border-[#e3d5c3] bg-[#fcf3e3] p-6 text-center shadow-2xl">
                    <img src="{{ asset('images/kelana/mascot-brownie.png') }}" alt="Maskot Brownies Kelana" class="mx-auto h-24 w-24 object-contain">
                    <h3 class="mt-3 font-serif text-xl font-bold text-[#593822]">Yakin ingin keluar dari akun?</h3>
                    <p class="mt-1 text-xs leading-relaxed text-[#6f5d50]">
                        Kamu akan keluar dari akun Brownies Kelana dan perlu masuk kembali untuk memantau progres pesanan.
                    </p>
                    <div class="mt-5 flex items-center justify-center gap-3">
                        <button type="button" data-close-modal="customer-logout-modal" class="btn-kelana-outline min-w-[125px] text-xs">
                            Batal
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn-kelana-danger min-w-[125px] text-xs">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endauth

    @stack('scripts')
</body>
</html>
