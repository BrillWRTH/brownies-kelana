@php
    $sidebarUser = auth()->user();
@endphp

<aside class="w-full min-w-0 shrink-0 lg:w-60">
    {{-- Navigasi Compact Mobile & Tablet (< lg) --}}
    <div class="rounded-2xl border border-[#e0cdb6] bg-[#ede0cd] p-3.5 shadow-xs lg:hidden">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#b9b0a5] text-xs font-bold text-white">
                    {{ strtoupper(substr($sidebarUser->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-xs font-bold text-[#2f2118]">{{ $sidebarUser->name }}</p>
                    <p class="truncate text-[11px] text-[#6f5d50]">{{ $sidebarUser->email }}</p>
                </div>
            </div>
            <button type="button" data-open-modal="customer-logout-modal"
                class="inline-flex shrink-0 items-center gap-1 rounded-full border border-red-200 bg-white/80 px-3 py-1.5 text-[11px] font-bold text-red-700 transition hover:bg-red-50">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                </svg>
                <span>Keluar</span>
            </button>
        </div>

        <nav class="mt-3 flex items-center gap-1.5 overflow-x-auto border-t border-[#dcc7ae] pt-3 text-[11px] font-semibold no-scrollbar">
            <a href="{{ route('dashboard') }}"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 transition {{ request()->routeIs('dashboard') && !request()->has('cek') ? 'bg-[#593822] text-white shadow-xs' : 'bg-[#f7ebd5]/80 text-[#593822] hover:bg-[#e3d2b8]' }}">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('dashboard') }}#cek-pembayaran"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#f7ebd5]/80 px-3.5 py-2 text-[#593822] transition hover:bg-[#e3d2b8]">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                </svg>
                <span>Cek Pembayaran</span>
            </a>

            <a href="{{ route('notifications.index') }}"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 transition {{ request()->routeIs('notifications.*') ? 'bg-[#593822] text-white shadow-xs' : 'bg-[#f7ebd5]/80 text-[#593822] hover:bg-[#e3d2b8]' }}">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span>Notifikasi</span>
                @if(($sharedCustomerUnreadCount ?? 0) > 0)
                    <span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[9px] font-bold text-white">{{ $sharedCustomerUnreadCount }}</span>
                @endif
            </a>

            <a href="{{ route('profile.show') }}"
                class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 transition {{ request()->routeIs('profile.*') ? 'bg-[#593822] text-white shadow-xs' : 'bg-[#f7ebd5]/80 text-[#593822] hover:bg-[#e3d2b8]' }}">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
                <span>Profil Saya</span>
            </a>
        </nav>
    </div>

    {{-- Sidebar Desktop (>= lg) --}}
    <div class="hidden overflow-hidden rounded-2xl border border-[#e0cdb6] bg-[#ede0cd] p-5 shadow-xs lg:block">
        <div class="flex items-center gap-3 border-b border-[#dcc7ae] pb-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#b9b0a5] text-sm font-bold text-white">
                {{ strtoupper(substr($sidebarUser->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-[#2f2118]">{{ $sidebarUser->name }}</p>
                <p class="truncate text-xs text-[#6f5d50]">{{ $sidebarUser->email }}</p>
            </div>
        </div>

        <nav class="mt-4 space-y-1.5 text-xs font-semibold">
            <a href="{{ route('dashboard') }}"
                class="flex items-center gap-2.5 rounded-full px-4 py-2.5 transition {{ request()->routeIs('dashboard') && !request()->has('cek') ? 'bg-[#593822] text-white shadow-xs' : 'text-[#593822] hover:bg-[#e3d2b8]' }}">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('dashboard') }}#cek-pembayaran"
                class="flex items-center gap-2.5 rounded-full px-4 py-2.5 transition text-[#593822] hover:bg-[#e3d2b8]">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                </svg>
                <span>Cek Pembayaran</span>
            </a>

            <a href="{{ route('notifications.index') }}"
                class="flex items-center justify-between rounded-full px-4 py-2.5 transition {{ request()->routeIs('notifications.*') ? 'bg-[#593822] text-white shadow-xs' : 'text-[#593822] hover:bg-[#e3d2b8]' }}">
                <span class="flex items-center gap-2.5">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span>Notifikasi</span>
                </span>
                @if(($sharedCustomerUnreadCount ?? 0) > 0)
                    <span class="rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ $sharedCustomerUnreadCount }}</span>
                @endif
            </a>

            <a href="{{ route('profile.show') }}"
                class="flex items-center gap-2.5 rounded-full px-4 py-2.5 transition {{ request()->routeIs('profile.*') ? 'bg-[#593822] text-white shadow-xs' : 'text-[#593822] hover:bg-[#e3d2b8]' }}">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
                <span>Profil Saya</span>
            </a>

            <button type="button" data-open-modal="customer-logout-modal"
                class="flex w-full items-center gap-2.5 rounded-full px-4 py-2.5 text-left font-bold text-[#6f5d50] transition hover:bg-red-100/70 hover:text-red-700">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                </svg>
                <span>Keluar</span>
            </button>
        </nav>
    </div>
</aside>
