@extends('layouts.admin')

@section('title', 'Riwayat Kirim Notifikasi — Panel Admin')
@section('kicker', 'RIWAYAT LOG NOTIFIKASI')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap gap-2 rounded-2xl border border-[#e8dfd3] bg-white p-4 text-xs font-semibold shadow-xs">
            <a href="{{ route('admin.notifications.index') }}" class="rounded-xl bg-[#fdfbf6] px-4 py-2 text-[#52311a] hover:bg-[#f9eddd]">Inbox Admin</a>
            <a href="{{ route('admin.notifications.templates') }}" class="rounded-xl bg-[#fdfbf6] px-4 py-2 text-[#52311a] hover:bg-[#f9eddd]">Template Pesan</a>
            <a href="{{ route('admin.notifications.create') }}" class="rounded-xl bg-[#fdfbf6] px-4 py-2 text-[#52311a] hover:bg-[#f9eddd]">Kirim Notifikasi Khusus</a>
            <a href="{{ route('admin.notifications.history') }}" class="rounded-xl bg-[#52311a] px-4 py-2 text-white">Riwayat Kirim</a>
        </div>

        @php
            $hasActiveHistoryFilter = $searchKeyword !== '' || $categoryFilter !== 'semua' || $channelFilter !== 'semua';
        @endphp

        <div class="rounded-2xl border border-[#e8dfd3] bg-white p-3.5 shadow-xs sm:p-4">
            <div class="flex items-center justify-between gap-2 lg:hidden">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-[#52311a]">Filter Riwayat Kirim</span>
                    @if($hasActiveHistoryFilter)
                        <span class="rounded-full bg-[#52311a] px-2 py-0.5 text-[10px] font-bold text-white">Aktif</span>
                    @endif
                </div>
                <button type="button" data-collapse-toggle="admin-notif-history-filter" aria-expanded="{{ $hasActiveHistoryFilter ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a]">
                    <span>{{ $hasActiveHistoryFilter ? 'Sembunyikan' : 'Tampilkan' }}</span>
                    <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 {{ $hasActiveHistoryFilter ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            <form id="admin-notif-history-filter" method="GET" action="{{ route('admin.notifications.history') }}"
                class="{{ $hasActiveHistoryFilter ? 'mt-3 grid' : 'hidden' }} gap-3 sm:grid-cols-4 lg:mt-0 lg:grid">
                <div>
                    <label class="kelana-label">Cari Pelanggan / Pesan</label>
                    <input type="text" name="q" value="{{ $searchKeyword }}" placeholder="Nama atau judul..." class="kelana-input py-2 text-xs">
                </div>
                <div>
                    <label class="kelana-label">Kategori</label>
                    <select name="category" class="kelana-input py-2 text-xs">
                        <option value="semua" @selected($categoryFilter === 'semua')>Semua Kategori</option>
                        <option value="pesanan" @selected($categoryFilter === 'pesanan')>Pesanan</option>
                        <option value="sistem" @selected($categoryFilter === 'sistem')>Sistem</option>
                    </select>
                </div>
                <div>
                    <label class="kelana-label">Kanal</label>
                    <select name="channel" class="kelana-input py-2 text-xs">
                        <option value="semua" @selected($channelFilter === 'semua')>Semua Kanal</option>
                        <option value="dashboard" @selected($channelFilter === 'dashboard')>Dashboard</option>
                        <option value="whatsapp_manual" @selected($channelFilter === 'whatsapp_manual')>WhatsApp Manual</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-kelana-primary flex-1 py-2 text-xs">Filter</button>
                    @if($hasActiveHistoryFilter)
                        <a href="{{ route('admin.notifications.history') }}" class="btn-kelana-outline px-3 py-2 text-xs">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#e8dfd3] bg-white shadow-xs">
            {{-- Kartu Riwayat Notifikasi Vertikal untuk Mobile & Tablet (< lg) tanpa geser horizontal --}}
            <div data-load-more-group class="grid grid-cols-1 gap-3 p-3 md:grid-cols-2 lg:hidden">
                @forelse($logs as $log)
                    <div data-load-more-item
                        class="{{ $loop->index >= 6 ? 'kelana-tablet-hidden' : '' }} rounded-2xl border border-[#e8dfd3] bg-[#fdfbf6] p-3.5 text-xs shadow-2xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#efe7dc] pb-2">
                            <div class="min-w-0">
                                <p class="truncate font-bold text-[#28211c]">{{ $log->user?->name ?? 'Pelanggan' }}</p>
                                <p class="text-[10px] text-[#796b62]">
                                    {{ $log->created_at?->format('d M Y H:i') }} WIB
                                    @if($log->order)
                                        &middot; <a href="{{ route('admin.orders.show', $log->order) }}" class="font-bold text-[#52311a] hover:underline">{{ $log->order->order_number }}</a>
                                    @endif
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="inline-block whitespace-nowrap rounded bg-[#f9eddd] px-2 py-0.5 text-[10px] font-bold text-[#52311a]">
                                    {{ $log->channel === 'whatsapp_manual' ? 'WhatsApp Manual' : 'Dashboard' }}
                                </span>
                                <p class="mt-0.5 text-[10px] font-semibold text-emerald-700">{{ ucfirst(str_replace('_', ' ', $log->delivery_status)) }}</p>
                            </div>
                        </div>

                        <div class="mt-2">
                            <p class="font-bold text-[#52311a]">{{ $log->title }}</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-[#5e524a]">{{ $log->message }}</p>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-[#796b62] md:col-span-2">
                        Belum ada riwayat notifikasi terkirim.
                    </div>
                @endforelse

                @if($logs->count() > 6)
                    <div data-load-more-wrapper class="pt-1 md:col-span-2">
                        <button type="button" data-load-more-btn data-load-more-step="6"
                            class="btn-kelana-outline w-full rounded-xl text-xs">
                            Tampilkan Lebih Banyak (<span data-load-more-remaining>{{ $logs->count() - 6 }}</span> riwayat lagi)
                        </button>
                    </div>
                @endif
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-[#efe7dc] text-left text-xs">
                    <thead class="bg-[#fdfbf6] text-[11px] font-bold text-[#936b49] uppercase">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Pelanggan</th>
                            <th class="px-4 py-3">Judul &amp; Isi Pesan</th>
                            <th class="px-4 py-3">Kanal &amp; Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3ece2]">
                        @forelse($logs as $log)
                            <tr class="hover:bg-[#fdfbf6]">
                                <td class="px-4 py-3.5 align-top whitespace-nowrap text-[#796b62]">
                                    {{ $log->created_at?->format('d M Y H:i') }} WIB
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#28211c]">{{ $log->user?->name ?? 'Pelanggan' }}</p>
                                    @if($log->order)
                                        <a href="{{ route('admin.orders.show', $log->order) }}" class="text-[11px] font-semibold text-[#52311a] hover:underline">
                                            {{ $log->order->order_number }}
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#52311a]">{{ $log->title }}</p>
                                    <p class="mt-0.5 text-[#5e524a]">{{ $log->message }}</p>
                                </td>
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <span class="rounded bg-[#f9eddd] px-2 py-0.5 text-[10px] font-bold text-[#52311a]">
                                        {{ $log->channel === 'whatsapp_manual' ? 'WhatsApp Manual' : 'Dashboard' }}
                                    </span>
                                    <p class="mt-1 text-[10px] font-semibold text-emerald-700">{{ ucfirst(str_replace('_', ' ', $log->delivery_status)) }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-[#796b62]">
                                    Belum ada riwayat notifikasi terkirim.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="border-t border-[#efe7dc] px-4 py-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

