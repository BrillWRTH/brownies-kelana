@extends('layouts.admin')

@section('title', 'Direktori Pelanggan — Panel Admin')
@section('kicker', 'MANAJEMEN PELANGGAN')

@section('content')
    <div class="space-y-5">
        <div class="rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs">
            <h1 class="font-serif text-xl font-bold text-[#28211c]">Direktori Akun Pelanggan</h1>
            <p class="mt-1 text-xs text-[#796b62]">
                Pantau riwayat transaksi pelanggan, verifikasi email, pencocokan pesanan WhatsApp, serta bantuan pemulihan akun.
            </p>
        </div>

        @php
            $hasActiveCustomerFilter = $searchKeyword !== '' || $statusFilter !== 'semua' || $verifiedFilter !== 'semua';
        @endphp

        <div class="rounded-2xl border border-[#e8dfd3] bg-white p-3.5 shadow-xs sm:p-4">
            <div class="flex items-center justify-between gap-2 xl:hidden">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-[#52311a]">Filter &amp; Pencarian Pelanggan</span>
                    @if($hasActiveCustomerFilter)
                        <span class="rounded-full bg-[#52311a] px-2 py-0.5 text-[10px] font-bold text-white">Aktif</span>
                    @endif
                </div>
                <button type="button" data-collapse-toggle="admin-customers-filter-body" aria-expanded="{{ $hasActiveCustomerFilter ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a]">
                    <span>{{ $hasActiveCustomerFilter ? 'Sembunyikan' : 'Tampilkan' }}</span>
                    <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 {{ $hasActiveCustomerFilter ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            <form id="admin-customers-filter-body" method="GET" action="{{ route('admin.customers.index') }}"
                class="{{ $hasActiveCustomerFilter ? 'mt-3 grid' : 'hidden' }} gap-3 sm:grid-cols-4 xl:mt-0 xl:grid">
            <div class="sm:col-span-2">
                <label class="kelana-label">Cari Nama / Kode / Email / HP</label>
                <input type="text" name="q" value="{{ $searchKeyword }}" placeholder="CUS-0045, Sinta, 0812..." class="kelana-input py-2 text-xs">
            </div>
            <div>
                <label class="kelana-label">Status Akun</label>
                <select name="status" class="kelana-input py-2 text-xs">
                    <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                    <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Dinonaktifkan</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="kelana-label">Verifikasi Email</label>
                    <select name="verified" class="kelana-input py-2 text-xs">
                        <option value="semua" @selected($verifiedFilter === 'semua')>Semua</option>
                        <option value="ya" @selected($verifiedFilter === 'ya')>Terverifikasi</option>
                        <option value="belum" @selected($verifiedFilter === 'belum')>Belum Verifikasi</option>
                    </select>
                </div>
                <button type="submit" class="btn-kelana-primary px-4 py-2 text-xs">Filter</button>
            </div>
        </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-[#e8dfd3] bg-white shadow-xs">
            {{-- Kartu Pelanggan Responsif Mobile & Tablet (< xl) dengan Load More --}}
            <div data-load-more-group class="grid grid-cols-1 gap-3 p-3 md:grid-cols-2 xl:hidden">
                @forelse($customers as $customer)
                    <div data-load-more-item
                        class="{{ $loop->index >= 6 ? 'kelana-tablet-hidden' : '' }} flex flex-col justify-between rounded-2xl border border-[#e8dfd3] bg-[#fdfbf6] p-3.5 text-xs shadow-2xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold text-[#936b49]">{{ $customer->customer_code ?? '-' }}</span>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="block truncate font-bold text-[#28211c] hover:underline">
                                    {{ $customer->name }}
                                </a>
                                <p class="truncate text-[11px] text-[#5e524a]">{{ $customer->email }}</p>
                                <p class="text-[11px] text-[#796b62]">WA: {{ $customer->phone ?: '-' }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-bold text-[#52311a]">Rp {{ number_format((int) ($customer->total_spent ?? 0), 0, ',', '.') }}</p>
                                <p class="text-[10px] text-[#796b62]">{{ $customer->orders_count }} pesanan</p>
                            </div>
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-[#efe7dc] pt-2.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($customer->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Aktif</span>
                                @else
                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-800">Nonaktif</span>
                                @endif
                                @if($customer->email_verified_at)
                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Terverifikasi</span>
                                @else
                                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Belum Verifikasi</span>
                                @endif
                            </div>
                            <a href="{{ route('admin.customers.show', $customer) }}"
                                class="rounded-lg bg-[#52311a] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#3f2411]">
                                Detail &rarr;
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-[#796b62] md:col-span-2">
                        Tidak ada pelanggan yang sesuai dengan filter.
                    </div>
                @endforelse

                @if($customers->count() > 6)
                    <div data-load-more-wrapper class="pt-1 md:col-span-2">
                        <button type="button" data-load-more-btn data-load-more-step="6"
                            class="btn-kelana-outline w-full rounded-xl text-xs">
                            Tampilkan Lebih Banyak (<span data-load-more-remaining>{{ $customers->count() - 6 }}</span> akun lagi)
                        </button>
                    </div>
                @endif
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <table class="min-w-full divide-y divide-[#efe7dc] text-left text-xs">
                    <thead class="bg-[#fdfbf6] text-[11px] font-bold text-[#936b49] uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode &amp; Nama Pelanggan</th>
                            <th class="px-4 py-3">Kontak &amp; Verifikasi</th>
                            <th class="px-4 py-3">Total Order</th>
                            <th class="px-4 py-3">Belanja Lunas</th>
                            <th class="px-4 py-3">Status Akun</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3ece2]">
                        @forelse($customers as $customer)
                            <tr class="hover:bg-[#fdfbf6]">
                                <td class="px-4 py-3.5">
                                    <p class="text-[10px] font-bold text-[#936b49]">{{ $customer->customer_code ?? '-' }}</p>
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="font-bold text-[#28211c] hover:text-[#52311a] hover:underline">
                                        {{ $customer->name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-[#5e524a]">
                                    <p>{{ $customer->email }}</p>
                                    <div class="mt-0.5 flex items-center gap-2 text-[11px]">
                                        <span>{{ $customer->phone ?: '-' }}</span>
                                        @if($customer->email_verified_at)
                                            <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Terverifikasi</span>
                                        @else
                                            <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Belum Verifikasi</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-[#28211c]">
                                    {{ $customer->orders_count }} pesanan
                                </td>
                                <td class="px-4 py-3.5 font-bold text-[#52311a]">
                                    Rp {{ number_format((int) ($customer->total_spent ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if($customer->is_active)
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-[10px] font-bold text-red-800">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('admin.customers.show', $customer) }}"
                                        class="inline-flex rounded-lg border border-[#dfd2c0] px-3 py-1 text-[11px] font-bold text-[#52311a] hover:bg-[#f9eddd]">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-[#796b62]">
                                    Tidak ada pelanggan yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($customers->hasPages())
                <div class="border-t border-[#efe7dc] px-4 py-3">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

