@php
    $cartItemsCount = $cart->items->count();
    $selectedItems = $cart->selectedItems();
    $selectedProductsCount = $selectedItems->count();
    $selectedQuantity = $cart->selectedQuantity();
    $selectedSubtotal = $cart->selectedSubtotalAmount();
    $unselectedProductsCount = max(0, $cartItemsCount - $selectedProductsCount);
    $availableItems = $cart->items->filter(fn ($cartItem) => $cartItem->isAvailable());
    $allAvailableSelected = $availableItems->isNotEmpty()
        && $availableItems->every(fn ($cartItem) => (bool) $cartItem->is_selected);
@endphp

@if($cart->items->isEmpty())
    <div class="mt-8 rounded-2xl border border-[#8f6743]/50 bg-white p-12 text-center shadow-xs">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#f7ebd5] text-[#593822]">
            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z" />
            </svg>
        </div>
        <h2 class="mt-4 font-serif text-lg font-bold text-[#593822]">Keranjang Kamu Masih Kosong</h2>
        <p class="mt-1 text-xs text-[#6f5a4a]">Yuk pilih brownies, bolu, atau burnt cheesecake favoritmu di katalog kami.</p>
        <a href="{{ route('products.index') }}" class="btn-kelana-primary mt-6 rounded-full text-xs">Jelajahi Produk &rarr;</a>
    </div>
@else
    <div class="mt-8 grid gap-8 lg:grid-cols-12">
        {{-- Daftar Item Keranjang & Catatan Pesanan --}}
        <div class="space-y-4 lg:col-span-8">
            {{-- Header Pilih Semua Produk ala Online Shop --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#8f6743]/50 bg-white px-4 py-3.5 shadow-xs">
                <label class="inline-flex cursor-pointer items-center gap-3 text-xs font-bold text-[#2f2118]">
                    <input type="checkbox"
                        data-cart-select-all
                        data-select-all-url="{{ route('cart.items.select-all') }}"
                        {{ $allAvailableSelected ? 'checked' : '' }}
                        class="h-4 w-4 cursor-pointer rounded border-[#8f6743] accent-[#593822] text-[#593822] focus:ring-[#a4804f]">
                    <span>Pilih Semua ({{ $cartItemsCount }} produk)</span>
                </label>

                <div class="flex items-center gap-4">
                    <span class="text-xs font-semibold text-[#6f5a4a]">
                        <span data-cart-selected-products>{{ $selectedProductsCount }}</span> produk dipilih
                    </span>
                    <div data-cart-delete-selected-wrapper class="{{ $selectedProductsCount > 0 ? '' : 'hidden' }}">
                        <form method="POST" action="{{ route('cart.items.destroy-selected') }}" data-ajax-cart-form>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-red-600 hover:underline">
                                Hapus Terpilih
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            @foreach($cart->items as $item)
                @php
                    $isAvailable = $item->isAvailable();
                    $isChecked = (bool) $item->is_selected;
                @endphp
                <div data-cart-item-card="{{ $item->id }}"
                    class="flex flex-col gap-4 rounded-2xl border p-4 shadow-xs transition sm:flex-row sm:items-center sm:justify-between {{ $isChecked ? 'border-[#8f6743]/70 bg-white' : 'border-[#d9c8b4]/80 bg-[#faf7f2] opacity-75' }}">
                    <div class="flex items-center gap-3.5 sm:gap-4">
                        <input type="checkbox"
                            data-cart-item-checkbox
                            data-cart-item-id="{{ $item->id }}"
                            data-toggle-url="{{ route('cart.items.toggle-select', $item) }}"
                            data-item-available="{{ $isAvailable ? '1' : '0' }}"
                            {{ $isChecked ? 'checked' : '' }}
                            {{ ! $isAvailable && ! $isChecked ? 'disabled' : '' }}
                            aria-label="Pilih {{ $item->product->name }} untuk checkout"
                            class="h-4 w-4 shrink-0 cursor-pointer rounded border-[#8f6743] accent-[#593822] text-[#593822] focus:ring-[#a4804f] disabled:cursor-not-allowed disabled:opacity-45">

                        <img src="{{ $item->product->primaryImageUrl() }}" alt="{{ $item->product->name }}" loading="lazy"
                            class="h-20 w-20 shrink-0 rounded-xl object-cover {{ $isAvailable ? '' : 'grayscale opacity-70' }}">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('products.show', $item->product->slug) }}" class="font-serif text-base font-semibold text-[#2f2118] hover:text-[#593822]">
                                    {{ $item->product->name }}
                                </a>
                                @if(! $isAvailable)
                                    <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-bold text-red-700">Stok Habis</span>
                                @endif
                            </div>
                            <p class="text-xs text-[#6f5a4a]">
                                {{ $item->variant?->name ?? 'Reguler' }} &middot; Rp {{ number_format($item->unitPrice(), 0, ',', '.') }}
                            </p>
                            @if($item->custom_note)
                                <p class="mt-1 text-xs font-medium text-[#8f6743]">Tulisan kue: “{{ $item->custom_note }}”</p>
                            @endif
                            @if(! $isAvailable && $isChecked)
                                <p class="mt-1 text-[11px] font-semibold text-red-600">Stok produk ini habis — batalkan centang atau hapus item agar bisa checkout produk lain.</p>
                            @elseif(! $isAvailable)
                                <p class="mt-1 text-[11px] text-[#8d7d70]">Tidak ikut di-checkout dan tetap tersimpan di keranjang.</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-5 pl-7 sm:justify-end sm:pl-0">
                        <div class="inline-flex items-center rounded-xl border border-[#8f6743]/50 bg-[#fcf3e3]">
                            <form method="POST" action="{{ route('cart.items.update', $item) }}" data-ajax-cart-form>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ max(0, $item->quantity - 1) }}">
                                <button type="submit" class="px-3 py-1.5 text-xs font-bold text-[#593822] hover:bg-[#e8decb]">&minus;</button>
                            </form>
                            <span class="px-3 text-xs font-bold">{{ $item->quantity }}</span>
                            <form method="POST" action="{{ route('cart.items.update', $item) }}" data-ajax-cart-form>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="quantity" value="{{ min(50, $item->quantity + 1) }}">
                                <button type="submit" @disabled($item->quantity >= 50)
                                    class="px-3 py-1.5 text-xs font-bold text-[#593822] transition hover:bg-[#e8decb] disabled:cursor-not-allowed disabled:opacity-40">+</button>
                            </form>
                        </div>

                        <div class="text-right">
                            <p class="text-sm font-bold text-[#593822]">Rp {{ number_format($item->lineSubtotal(), 0, ',', '.') }}</p>
                            <form method="POST" action="{{ route('cart.items.destroy', $item) }}" data-ajax-cart-form class="mt-0.5">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Form Catatan Pesanan Keseluruhan --}}
            <form method="POST" action="{{ route('cart.note.update') }}" data-ajax-cart-form class="kelana-card p-5">
                @csrf
                @method('PATCH')
                <label for="order_note" class="kelana-label">Catatan pesanan (opsional)</label>
                <div class="mt-1 flex flex-col gap-3 sm:flex-row">
                    <input id="order_note" name="order_note" type="text" value="{{ old('order_note', $cart->order_note) }}"
                        placeholder="Contoh: Tanpa kartu ucapan. Terima kasih." class="kelana-input">
                    <button type="submit" class="btn-kelana-outline shrink-0 text-xs">Simpan Catatan</button>
                </div>
            </form>
        </div>

        {{-- Ringkasan Pemesanan (Hanya Item Terpilih) --}}
        <div class="lg:col-span-4">
            <div class="kelana-card lg:sticky lg:top-24">
                <div class="kelana-card-header">Ringkasan Pemesanan</div>
                <div class="p-5">
                    <div id="cart-page-summary-items" class="space-y-2 border-b border-[#efe2ce] pb-4 text-xs">
                        @forelse($selectedItems as $item)
                            <div class="flex justify-between gap-2 text-[#5e4d3e]">
                                <span>{{ $item->quantity }}&times; {{ $item->product->name }} &middot; {{ $item->variant?->name ?? 'Reguler' }}</span>
                                <span class="shrink-0 font-semibold text-[#2f2118]">Rp {{ number_format($item->lineSubtotal(), 0, ',', '.') }}</span>
                            </div>
                        @empty
                            <p class="text-xs italic text-[#8f7968]">Belum ada produk yang dipilih.</p>
                        @endforelse
                    </div>

                    <div class="mt-4 space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2 text-[#6f5a4a]">
                            <span>Subtotal &middot; <span data-cart-selected-qty>{{ $selectedQuantity }}</span> item dipilih</span>
                            <span data-cart-selected-subtotal class="shrink-0 whitespace-nowrap text-base font-bold text-[#593822]">Rp {{ number_format($selectedSubtotal, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-[11px] text-[#8f7968]">Ongkos kirim atau pickup dihitung saat halaman checkout.</p>
                    </div>

                    <div data-cart-selection-note
                        class="mt-3 rounded-xl px-3 py-2 text-[11px] {{ $selectedProductsCount === 0 ? 'bg-amber-50 font-medium text-amber-800' : ($unselectedProductsCount > 0 ? 'bg-[#fcf3e3] text-[#6f5d50]' : 'hidden') }}">
                        @if($selectedProductsCount === 0)
                            Pilih minimal 1 produk di samping untuk melanjutkan checkout.
                        @elseif($unselectedProductsCount > 0)
                            {{ $unselectedProductsCount }} produk tidak dicentang &amp; akan tetap tersimpan di keranjang.
                        @endif
                    </div>

                    @if(auth()->check() && ! auth()->user()->hasVerifiedEmail())
                        <div class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-[11px] text-amber-900">
                            <p class="font-bold">Email belum diverifikasi</p>
                            <p class="mt-0.5">Verifikasi email kamu terlebih dahulu untuk bisa lanjut ke checkout.</p>
                            <a href="{{ route('verification.notice') }}" class="mt-1.5 inline-block font-bold text-[#593822] underline">Verifikasi Sekarang &rarr;</a>
                        </div>
                    @endif

                    <div class="mt-5 space-y-2.5">
                        <a href="{{ route('checkout.index') }}"
                            data-cart-checkout-btn
                            data-selected-count="{{ $selectedProductsCount }}"
                            class="btn-kelana-primary w-full rounded-lg text-xs {{ $selectedProductsCount === 0 ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <span>Lanjut Checkout</span>
                            <span data-cart-checkout-count class="{{ $selectedProductsCount > 0 ? '' : 'hidden' }}">({{ $selectedQuantity }})</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="{{ route('products.index') }}" class="btn-kelana-outline w-full rounded-lg text-xs">
                            Lanjut Belanja
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
