@extends('layouts.admin')

@section('title', 'Kelola Produk Katalog — Panel Admin')
@section('kicker', 'MANAJEMEN PRODUK & STOK')

@section('content')
    <div class="space-y-5">
        {{-- Breadcrumb Navigasi Admin Produk --}}
        @include('partials.breadcrumb', ['items' => ['Panel Admin' => route('admin.dashboard'), 'Katalog Produk' => null]])

        <div class="flex flex-col gap-4 rounded-2xl border border-[#e8dfd3] bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="font-serif text-xl font-bold text-[#28211c]">Daftar Produk Brownies Kelana</h1>
                <p class="mt-1 text-xs text-[#796b62]">
                    Atur harga varian, foto galeri, status Tersedia/Habis, dan badge spesial K3Mart.
                </p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="btn-kelana-primary shrink-0 self-start px-4 py-2 text-xs whitespace-nowrap sm:self-auto">
                + Tambah Produk Baru
            </a>
        </div>

        @php
            $hasActiveProductFilter = $searchKeyword !== '' || (string) $categoryId !== '' || $statusFilter !== '';
        @endphp

        {{-- Pencarian & Filter Produk (Collapsible pada Mobile & Tablet < xl) --}}
        <div class="rounded-2xl border border-[#e8dfd3] bg-white p-3.5 shadow-xs sm:p-4">
            <div class="flex items-center justify-between gap-2 xl:hidden">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-[#52311a]">Filter &amp; Pencarian Produk</span>
                    @if($hasActiveProductFilter)
                        <span class="rounded-full bg-[#52311a] px-2 py-0.5 text-[10px] font-bold text-white">Aktif</span>
                    @endif
                </div>
                <button type="button" data-collapse-toggle="admin-products-filter-body" aria-expanded="{{ $hasActiveProductFilter ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1 rounded-lg border border-[#d6c5b3] bg-[#fdfbf6] px-2.5 py-1 text-[11px] font-bold text-[#52311a]">
                    <span>{{ $hasActiveProductFilter ? 'Sembunyikan' : 'Tampilkan' }}</span>
                    <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 {{ $hasActiveProductFilter ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            <form id="admin-products-filter-body" method="GET" action="{{ route('admin.products.index') }}"
                class="{{ $hasActiveProductFilter ? 'mt-3 grid' : 'hidden' }} gap-3 sm:grid-cols-4 xl:mt-0 xl:grid">
            <div>
                <label class="kelana-label">Cari Nama / Kode Produk</label>
                <input type="text" name="q" value="{{ $searchKeyword }}" placeholder="PRD-001 atau Brownies..." class="kelana-input h-[42px] py-2 text-xs">
            </div>

            <div>
                <label class="kelana-label">Kategori</label>
                <select name="category_id" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="kelana-label">Status Katalog</label>
                <select name="status" class="kelana-input h-[42px] py-2 text-xs">
                    <option value="">Semua Status</option>
                    <option value="tersedia" @selected($statusFilter === 'tersedia')>Tersedia &amp; Aktif</option>
                    <option value="habis" @selected($statusFilter === 'habis')>Stok Habis</option>
                    <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Disembunyikan (Nonaktif)</option>
                    <option value="k3mart" @selected($statusFilter === 'k3mart')>Khusus K3Mart</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-kelana-primary flex-1 text-xs">Terapkan Filter</button>
                @if($hasActiveProductFilter)
                    <a href="{{ route('admin.products.index') }}" class="btn-kelana-outline px-3 text-xs">Reset</a>
                @endif
            </div>
        </form>
        </div>

        {{-- Tabel Produk Desktop (>= xl) + Kartu Produk Mobile & Tablet (< xl) --}}
        <div class="overflow-hidden rounded-2xl border border-[#e8dfd3] bg-white shadow-xs">
            {{-- Kartu Mobile & Tablet (< xl, termasuk iPad Mini & iPad Pro 13 agar tombol Edit/Hapus langsung terlihat) --}}
            <div data-load-more-group class="grid grid-cols-1 gap-3 p-3 md:grid-cols-2 xl:hidden">
                @forelse($products as $product)
                    <div data-load-more-item
                        class="{{ $loop->index >= 6 ? 'kelana-tablet-hidden' : '' }} flex flex-col justify-between rounded-2xl border border-[#e8dfd3] bg-[#fdfbf6] p-3.5 text-xs shadow-2xs">
                        <div>
                            <div class="flex items-start gap-3">
                                <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" loading="lazy"
                                    class="h-14 w-14 shrink-0 rounded-xl border border-[#e8dfd3] object-cover">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[10px] font-bold text-[#936b49]">{{ $product->product_code }} &middot; {{ $product->category?->name ?? '-' }}</span>
                                        <span class="shrink-0 whitespace-nowrap font-bold text-[#52311a]">Rp {{ number_format($product->base_price, 0, ',', '.') }}</span>
                                    </div>
                                    <a href="{{ route('admin.products.edit', $product) }}" class="mt-0.5 block truncate font-bold text-[#28211c] hover:underline">
                                        {{ $product->name }}
                                    </a>
                                    <p class="text-[11px] text-[#796b62]">{{ $product->variants->count() }} varian</p>
                                </div>
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}" data-ajax-product-toggle>
                                    @csrf
                                    <input type="hidden" name="field" value="is_available">
                                    <button type="submit"
                                        class="rounded-full px-2.5 py-1 text-[10px] font-bold transition {{ $product->is_available ? 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'bg-red-50 text-red-800 hover:bg-red-100' }}">
                                        {{ $product->is_available ? 'Tersedia' : 'Stok Habis' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}" data-ajax-product-toggle>
                                    @csrf
                                    <input type="hidden" name="field" value="is_active">
                                    <button type="submit"
                                        class="rounded-full px-2.5 py-1 text-[10px] font-bold transition {{ $product->is_active ? 'bg-blue-50 text-blue-800 hover:bg-blue-100' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                        {{ $product->is_active ? 'Tampil di Toko' : 'Disembunyikan' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center gap-2 border-t border-[#efe7dc] pt-2.5">
                            <a href="{{ route('admin.products.edit', $product) }}"
                                class="flex-1 rounded-lg bg-[#52311a] px-3 py-1.5 text-center text-[11px] font-bold text-white hover:bg-[#3f2411]">
                                Edit Produk
                            </a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                data-swal-confirm="Hapus produk {{ $product->name }} dari katalog? Riwayat pesanan lama tetap aman.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-[11px] font-bold text-red-700 hover:bg-red-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-[#796b62] md:col-span-2">
                        Tidak ada produk yang cocok dengan filter.
                    </div>
                @endforelse

                @if($products->count() > 6)
                    <div data-load-more-wrapper class="pt-1 md:col-span-2">
                        <button type="button" data-load-more-btn data-load-more-step="6"
                            class="btn-kelana-outline w-full rounded-xl text-xs">
                            Tampilkan Lebih Banyak (<span data-load-more-remaining>{{ $products->count() - 6 }}</span> produk lagi)
                        </button>
                    </div>
                @endif
            </div>

            <div class="hidden overflow-x-auto xl:block">
                <table class="min-w-full divide-y divide-[#efe7dc] text-left text-xs">
                    <thead class="bg-[#fdfbf6] text-[11px] font-bold text-[#936b49] uppercase">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Kategori &amp; Badge</th>
                            <th class="px-4 py-3">Varian &amp; Harga</th>
                            <th class="px-4 py-3">Stok</th>
                            <th class="px-4 py-3">Visibilitas</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#f3ece2]">
                        @forelse($products as $product)
                            <tr class="hover:bg-[#fdfbf6]">
                                <td class="px-4 py-3.5 align-top">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" loading="lazy"
                                            class="h-12 w-12 shrink-0 rounded-xl border border-[#e8dfd3] object-cover">
                                        <div>
                                            <p class="text-[10px] font-bold text-[#936b49]">{{ $product->product_code }}</p>
                                            <a href="{{ route('admin.products.edit', $product) }}" class="font-bold text-[#28211c] hover:text-[#52311a] hover:underline">
                                                {{ $product->name }}
                                            </a>
                                            <p class="max-w-xs truncate text-[11px] text-[#796b62]">{{ $product->tagline }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <span class="font-semibold text-[#52311a]">{{ $product->category?->name ?? '-' }}</span>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @if($product->is_featured)
                                            <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">Favorit</span>
                                        @endif
                                        @if($product->is_k3mart)
                                            <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-900">K3Mart</span>
                                        @endif
                                        @if($product->allows_custom_note)
                                            <span class="rounded bg-[#f9eddd] px-1.5 py-0.5 text-[10px] font-bold text-[#52311a]">Custom Note</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <p class="font-bold text-[#28211c]">Mulai Rp {{ number_format($product->base_price, 0, ',', '.') }}</p>
                                    <p class="mt-0.5 text-[11px] text-[#796b62]">{{ $product->variants->count() }} varian</p>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}" data-ajax-product-toggle>
                                        @csrf
                                        <input type="hidden" name="field" value="is_available">
                                        <button type="submit"
                                            class="rounded-full px-2.5 py-1 text-[10px] font-bold transition {{ $product->is_available ? 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'bg-red-50 text-red-800 hover:bg-red-100' }}">
                                            {{ $product->is_available ? 'Tersedia' : 'Stok Habis' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}" data-ajax-product-toggle>
                                        @csrf
                                        <input type="hidden" name="field" value="is_active">
                                        <button type="submit"
                                            class="rounded-full px-2.5 py-1 text-[10px] font-bold transition {{ $product->is_active ? 'bg-blue-50 text-blue-800 hover:bg-blue-100' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                                            {{ $product->is_active ? 'Tampil di Toko' : 'Disembunyikan' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.products.edit', $product) }}"
                                            class="inline-flex h-8 items-center justify-center rounded-lg border border-[#dfd2c0] px-3 text-[11px] font-bold text-[#52311a] hover:bg-[#f9eddd]">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline-block"
                                            data-swal-confirm="Hapus produk {{ $product->name }} dari katalog? Riwayat pesanan lama tetap aman.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 items-center justify-center rounded-lg border border-red-200 px-3 text-[11px] font-bold text-red-700 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-[#796b62]">
                                    Tidak ada produk yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
                <div class="border-t border-[#efe7dc] px-4 py-3">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

