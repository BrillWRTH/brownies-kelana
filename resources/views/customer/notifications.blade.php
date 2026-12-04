@extends('layouts.app')

@section('title', 'Notifikasi Pelanggan — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-8 lg:px-8">
        @include('partials.breadcrumb', ['items' => ['Dashboard' => route('dashboard'), 'Notifikasi' => null]])

        <div class="flex flex-col gap-5 lg:flex-row lg:gap-6">
            @include('partials.customer-sidebar')

            <div data-seamless-container="customer-notifications" class="min-w-0 flex-1 space-y-5 sm:space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#e3d5c3] bg-white p-4 shadow-xs sm:p-5">
                    <div>
                        <h1 class="font-serif text-xl font-bold text-[#593822] sm:text-2xl">Notifikasi</h1>
                        <p class="text-xs text-[#6f5a4a]">Semua informasi terbaru mengenai pesanan dan sistem akunmu.</p>
                    </div>
                    @if($notifications->isNotEmpty())
                        <div data-notif-read-all-wrapper class="{{ ($sharedCustomerUnreadCount ?? 0) > 0 ? '' : 'hidden' }}">
                            <form method="POST" action="{{ route('notifications.read-all') }}" data-ajax-notif-read-all>
                                @csrf
                                <button type="submit" class="btn-kelana-outline rounded-full text-xs">Tandai Semua Dibaca</button>
                            </form>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('notifications.index') }}" data-seamless-link="customer-notifications"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $categoryFilter === 'semua' ? 'border-[#593822] bg-[#593822] text-white' : 'border-[#8f6743] bg-white text-[#593822] hover:bg-[#f7ebd5]' }}">
                        Semua ({{ $counts['all'] }})
                    </a>
                    <a href="{{ route('notifications.index', ['kategori' => 'pesanan']) }}" data-seamless-link="customer-notifications"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $categoryFilter === 'pesanan' ? 'border-[#593822] bg-[#593822] text-white' : 'border-[#8f6743] bg-white text-[#593822] hover:bg-[#f7ebd5]' }}">
                        Pesanan ({{ $counts['pesanan'] }})
                    </a>
                    <a href="{{ route('notifications.index', ['kategori' => 'sistem']) }}" data-seamless-link="customer-notifications"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $categoryFilter === 'sistem' ? 'border-[#593822] bg-[#593822] text-white' : 'border-[#8f6743] bg-white text-[#593822] hover:bg-[#f7ebd5]' }}">
                        Sistem ({{ $counts['sistem'] }})
                    </a>
                </div>

                @if($notifications->isEmpty())
                    <div class="kelana-card p-10 text-center">
                        <h2 class="font-serif text-base font-bold text-[#593822]">Belum ada notifikasi</h2>
                        <p class="mt-1 text-xs text-[#6f5a4a]">Informasi terbaru tentang pesanan dan sistem akan tampil di sini.</p>
                    </div>
                @else
                    <div class="space-y-3" data-notif-list>
                        @foreach($notifications as $notif)
                            <form method="POST" action="{{ route('notifications.read', $notif) }}" data-ajax-notif-read data-notif-id="{{ $notif->id }}">
                                @csrf
                                <button type="submit" data-notif-card
                                    class="w-full rounded-2xl border p-3.5 text-left transition sm:p-4 {{ $notif->read_at ? 'border-[#8f6743]/40 bg-white hover:bg-[#fcf3e3]/60' : 'border-[#8f6743] bg-[#f7ebd5] hover:bg-[#efe2ce]' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-[#593822] px-2.5 py-0.5 text-[10px] font-bold text-white uppercase">{{ $notif->category }}</span>
                                            <h3 class="text-xs font-semibold text-[#2f2118] sm:text-sm">{{ $notif->title }}</h3>
                                            @if(! $notif->read_at)
                                                <span data-notif-unread-dot class="h-2 w-2 rounded-full bg-red-600"></span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-[#6f5a4a]">{{ $notif->created_at->locale('id')->isoFormat('D MMM YYYY · HH:mm') }} WIB</span>
                                    </div>
                                    <p class="mt-2 text-xs leading-relaxed text-[#5e4d3e]">{{ $notif->message }}</p>
                                </button>
                            </form>
                        @endforeach
                    </div>

                    @if($notifications->hasPages())
                        <div class="mt-4" data-seamless-pagination>
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif

                @include('partials.customer-help-banner')
            </div>
        </div>
    </section>
@endsection

