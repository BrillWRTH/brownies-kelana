<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin — Brownies Kelana')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,400;0,700;0,900;1,400;1,700&display=swap" rel="stylesheet">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#fcf3e3] text-[#2f2118] antialiased">
    @php
        $adminUnread = $sharedAdminUnreadCount ?? 0;
        $latestAdminNotif = $sharedLatestAdminNotification ?? null;
        $latestAdminPayload = $latestAdminNotif ? [
            'id' => $latestAdminNotif->id,
            'title' => $latestAdminNotif->title,
            'message' => $latestAdminNotif->message,
            'category' => $latestAdminNotif->category,
            'action_url' => $latestAdminNotif->action_url ?: route('admin.notifications.index'),
        ] : null;
    @endphp
    <div id="admin-notif-config"
        class="hidden"
        data-unread-count="{{ $adminUnread }}"
        data-just-logged-in="{{ session('admin_just_logged_in') ? '1' : '0' }}"
        data-poll-url="{{ route('admin.notifications.poll') }}"
        data-inbox-url="{{ route('admin.notifications.index') }}"
        data-latest='@json($latestAdminPayload)'></div>

    <div class="flex min-h-screen">
        {{-- Sidebar Kiri Admin Panel Ringkas, Sticky & Proporsional pada >= lg --}}
        <aside class="no-print hidden w-60 shrink-0 flex-col bg-[#674732] text-[#f7ebd5] shadow-sm lg:sticky lg:top-4 lg:my-4 lg:ml-4 lg:flex lg:max-h-[calc(100vh-2rem)] lg:self-start lg:overflow-y-auto lg:rounded-2xl">
            <div class="px-5 pb-4 pt-5">
                <a href="{{ route('admin.dashboard') }}" class="block leading-tight">
                    <span class="block font-serif text-xl font-bold text-white">Brownies Kelana</span>
                    <span class="mt-0.5 block text-[11px] font-medium text-[#e8decb]/85">Panel Admin</span>
                </a>
            </div>

            <nav class="space-y-1 px-4 text-xs font-semibold">
                <a href="{{ route('admin.dashboard') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.orders.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.orders.index', 'admin.orders.create', 'admin.orders.show', 'admin.orders.edit') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Pesanan</span>
                </a>
                <a href="{{ route('admin.orders.recap') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.orders.recap') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Rekap Produksi</span>
                </a>
                <a href="{{ route('admin.products.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.products.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Produk</span>
                </a>
                <a href="{{ route('admin.reviews.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.reviews.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Ulasan</span>
                </a>
                <a href="{{ route('admin.settings.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Pengaturan</span>
                </a>
                <a href="{{ route('admin.customers.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.customers.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Pelanggan</span>
                </a>
                <a href="{{ route('admin.notifications.index') }}"
                    class="flex items-center justify-between rounded-xl px-4 py-2 transition {{ request()->routeIs('admin.notifications.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822] hover:text-white' }}">
                    <span>Notifikasi</span>
                    @if($adminUnread > 0)
                        <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ $adminUnread }}</span>
                    @endif
                </a>
            </nav>

            <div class="mt-4 space-y-2 border-t border-[#7d563c]/60 px-4 pb-6 pt-4">
                <a href="{{ route('products.index') }}" target="_blank"
                    class="flex items-center justify-center gap-1.5 rounded-xl border border-[#8f6743] bg-[#593822]/60 px-3 py-2 text-xs font-bold text-[#fcf3e3] transition hover:bg-[#492d1a]">
                    <span>Lihat Katalog Produk</span>
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                    </svg>
                </a>
                <button type="button" data-open-modal="admin-logout-modal"
                    class="w-full rounded-xl bg-[#492d1a]/70 px-3 py-2 text-xs font-bold text-[#f7ebd5] transition hover:bg-red-800 hover:text-white">
                    Logout Admin
                </button>
            </div>
        </aside>

        {{-- Konten Utama Panel Admin --}}
        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            {{-- Topbar Ringkas dengan Hamburger Menu Mobile --}}
            <header class="no-print sticky top-0 z-30 flex items-center justify-between gap-2 border-b border-[#efe2ce] bg-[#fcf3e3]/95 px-3 py-3 backdrop-blur-sm sm:px-8 lg:py-4">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button type="button" data-drawer-toggle="admin-mobile-drawer"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[#d9c8b4] bg-white text-[#593822] shadow-2xs transition hover:bg-[#f7ebd5] lg:hidden"
                        aria-label="Buka Menu Admin" aria-controls="admin-mobile-drawer">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="truncate font-serif text-base font-bold text-[#593822] lg:hidden">
                        Brownies Kelana
                    </a>
                    <span class="hidden text-[11px] font-semibold tracking-wide text-[#8f6743] uppercase lg:inline">@yield('kicker', 'ADMIN PANEL')</span>
                </div>
                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <a href="{{ route('admin.notifications.index') }}" class="relative rounded-full border border-[#d9c8b4] bg-white p-2 text-[#593822] transition hover:bg-[#f7ebd5]" aria-label="Notifikasi Admin">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span data-admin-notif-badge class="{{ $adminUnread > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $adminUnread }}</span>
                    </a>
                    <div class="hidden text-right sm:block">
                        <p class="text-xs font-bold text-[#2f2118]">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-[#796b62]">Admin UMKM Kelana</p>
                    </div>
                </div>
            </header>

            {{-- Slide-Over Hamburger Navigation Drawer Admin (< lg) --}}
            <div id="admin-mobile-drawer-backdrop" data-drawer-backdrop="admin-mobile-drawer"
                class="no-print hidden fixed inset-0 z-50 bg-black/45 backdrop-blur-[1px] lg:hidden"></div>
            <aside id="admin-mobile-drawer" data-mobile-drawer data-drawer-side="left" aria-hidden="true"
                class="no-print fixed left-0 top-0 z-50 flex h-full w-72 max-w-[85vw] -translate-x-full flex-col bg-[#674732] text-[#f7ebd5] shadow-2xl transition-transform duration-300 lg:hidden">
                <div class="flex items-center justify-between border-b border-[#7d563c]/70 px-5 py-4">
                    <div>
                        <span class="block font-serif text-lg font-bold text-white">Brownies Kelana</span>
                        <span class="block text-[11px] text-[#e8decb]/85">{{ auth()->user()->name }} &middot; Panel Admin</span>
                    </div>
                    <button type="button" data-drawer-close="admin-mobile-drawer"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-[#fcf3e3] hover:bg-[#492d1a]"
                        aria-label="Tutup Menu Admin">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-4 text-sm font-semibold">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('admin.orders.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.orders.index', 'admin.orders.create', 'admin.orders.show', 'admin.orders.edit') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Pesanan</span>
                    </a>
                    <a href="{{ route('admin.orders.recap') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.orders.recap') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Rekap Produksi</span>
                    </a>
                    <a href="{{ route('admin.products.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.products.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Produk</span>
                    </a>
                    <a href="{{ route('admin.reviews.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.reviews.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Ulasan</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.settings.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Pengaturan</span>
                    </a>
                    <a href="{{ route('admin.customers.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.customers.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Pelanggan</span>
                    </a>
                    <a href="{{ route('admin.notifications.index') }}" class="flex items-center justify-between rounded-xl px-4 py-2.5 transition {{ request()->routeIs('admin.notifications.*') ? 'bg-[#492d1a] text-white shadow-xs' : 'text-[#f7ebd5] hover:bg-[#593822]' }}">
                        <span>Notifikasi</span>
                        @if($adminUnread > 0)
                            <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ $adminUnread }}</span>
                        @endif
                    </a>
                </nav>

                <div class="space-y-2 border-t border-[#7d563c]/70 p-4">
                    <a href="{{ route('products.index') }}" target="_blank"
                        class="flex items-center justify-center gap-1.5 rounded-xl border border-[#8f6743] bg-[#593822]/70 px-3 py-2.5 text-xs font-bold text-[#fcf3e3] transition hover:bg-[#492d1a]">
                        <span>Lihat Katalog Produk</span>
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </a>
                    <button type="button" data-open-modal="admin-logout-modal"
                        class="w-full rounded-xl bg-red-700/90 px-3 py-2.5 text-xs font-bold text-white transition hover:bg-red-800">
                        Logout Admin
                    </button>
                </div>
            </aside>

            {{-- Notifikasi Pop-up SweetAlert Pojok Kanan Atas --}}
            @include('partials.sweetalert')

            <main class="flex-1 px-4 py-4 pb-8 sm:px-8 sm:py-6 sm:pb-10">
                @yield('content')
            </main>

            {{-- Footer Ringkas Panel Admin agar seimbang pada seluruh layar tablet & desktop --}}
            <footer class="no-print mt-auto border-t border-[#efe2ce] bg-[#f7ebd5]/60 px-4 py-3.5 text-[11px] text-[#796b62] sm:px-8">
                <div class="flex flex-col items-center justify-between gap-2 sm:flex-row">
                    <p class="font-medium text-[#593822]">
                        &copy; {{ date('Y') }} Brownies Kelana &middot; Panel Admin
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                        <a href="{{ route('admin.orders.index') }}" class="font-semibold transition hover:text-[#593822]">Pesanan</a>
                        <a href="{{ route('admin.orders.recap') }}" class="font-semibold transition hover:text-[#593822]">Rekap Produksi</a>
                        <a href="{{ route('admin.products.index') }}" class="font-semibold transition hover:text-[#593822]">Produk</a>
                        <a href="{{ route('admin.settings.index') }}" class="font-semibold transition hover:text-[#593822]">Pengaturan</a>
                        <a href="{{ route('home') }}" target="_blank" class="font-bold text-[#593822] hover:underline">Lihat Toko &rarr;</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    {{-- Modal Konfirmasi Logout Admin --}}
    <div id="admin-logout-modal" class="no-print hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-md rounded-2xl border border-[#8f6743] bg-[#fcf3e3] p-6 text-center shadow-2xl">
            <h3 class="font-serif text-lg font-bold text-[#593822]">Logout dari Panel Admin?</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-[#5e4d3e]">
                Sesi admin Anda ({{ auth()->user()->email }}) akan diakhiri. Anda perlu login kembali untuk mengelola pesanan.
            </p>
            <div class="mt-5 flex items-center justify-center gap-3">
                <button type="button" data-close-modal="admin-logout-modal" class="btn-kelana-outline min-w-[140px] text-xs">Tetap di Panel</button>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn-kelana-danger min-w-[140px] text-xs">Logout Admin</button>
                </form>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
