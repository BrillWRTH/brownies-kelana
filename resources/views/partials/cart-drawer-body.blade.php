@php
    $cart = $cart ?? null;
    $cartItemsCount = $cart ? $cart->items->count() : 0;
    $cartSelectedItems = $cart ? $cart->selectedItems() : collect();
    $cartSelectedProductsCount = $cartSelectedItems->count();
    $cartSelectedQty = $cart ? $cart->selectedQuantity() : 0;
    $cartSelectedSubtotal = $cart ? $cart->selectedSubtotalAmount() : 0;
    $cartUnselectedProductsCount = max(0, $cartItemsCount - $cartSelectedProductsCount);
    $cartAvailableItems = $cart ? $cart->items->filter(fn ($cartItem) => $cartItem->isAvailable()) : collect();
    $cartAllAvailableSelected = $cartAvailableItems->isNotEmpty()
        && $cartAvailableItems->every(fn ($cartItem) => (bool) $cartItem->is_selected);
@endphp

<div class="flex items-center justify-between border-b border-[#efe2ce] bg-white px-6 py-4">
    <div class="flex items-center gap-2">
        <h2 class="text-sm font-bold text-[#2f2118]">Keranjang</h2>
        @if($cartItemsCount > 0)
            <span class="rounded-full bg-[#f7ebd5] px-2 py-0.5 text-[11px] font-bold text-[#593822]">
                {{ $cartItemsCount }} produk
            </span>
        @endif
    </div>
    <button type="button" data-close-cart-drawer class="rounded-lg p-1 text-[#2f2118] transition hover:bg-[#f7ebd5]" aria-label="Tutup Keranjang">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
</div>

@if($cart && $cart->items->isNotEmpty())
    {{-- Bar Pilih Semua Produk di Drawer --}}
    <div class="flex items-center justify-between border-b border-[#efe2ce] bg-[#fcf3e3]/60 px-6 py-2.5">
        <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-bold text-[#2f2118]">
            <input type="checkbox"
                data-cart-select-all
                data-select-all-url="{{ route('cart.items.select-all') }}"
                {{ $cartAllAvailableSelected ? 'checked' : '' }}
                class="h-4 w-4 cursor-pointer rounded border-[#8f6743] accent-[#593822] text-[#593822] focus:ring-[#a4804f]">
            <span>Pilih Semua ({{ $cartItemsCount }})</span>
        </label>

        <div class="flex items-center gap-3">
            <span class="text-[11px] font-semibold text-[#6f5d50]">
                <span data-cart-selected-products>{{ $cartSelectedProductsCount }}</span> dipilih
            </span>
            <div data-cart-delete-selected-wrapper class="{{ $cartSelectedProductsCount > 0 ? '' : 'hidden' }}">
                <form method="POST" action="{{ route('cart.items.destroy-selected') }}" data-ajax-cart-form>
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="from_drawer" value="1">
                    <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">
                        Hapus Terpilih
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="flex-1 overflow-y-auto px-6 py-5">
    @if($cart && $cart->items->isNotEmpty())
        <div class="space-y-3.5">
            @foreach($cart->items as $item)
                @php
                    $isAvailable = $item->isAvailable();
                    $isChecked = (bool) $item->is_selected;
                @endphp
                <div data-cart-item-card="{{ $item->id }}"
                    class="flex items-start gap-3 rounded-2xl border p-3 transition {{ $isChecked ? 'border-[#8f6743]/70 bg-[#fcf3e3]/70' : 'border-[#e8decb] bg-[#faf7f2] opacity-75' }}">
                    <div class="flex pt-6">
                        <input type="checkbox"
                            data-cart-item-checkbox
                            data-cart-item-id="{{ $item->id }}"
                            data-toggle-url="{{ route('cart.items.toggle-select', $item) }}"
                            data-item-available="{{ $isAvailable ? '1' : '0' }}"
                            {{ $isChecked ? 'checked' : '' }}
                            {{ ! $isAvailable && ! $isChecked ? 'disabled' : '' }}
                            aria-label="Pilih {{ $item->product->name }} untuk checkout"
                            class="h-4 w-4 shrink-0 cursor-pointer rounded border-[#8f6743] accent-[#593822] text-[#593822] focus:ring-[#a4804f] disabled:cursor-not-allowed disabled:opacity-45">
                    </div>

                    <img src="{{ $item->product->primaryImageUrl() }}" alt="{{ $item->product->name }}" loading="lazy"
                        class="h-16 w-16 shrink-0 rounded-xl object-cover {{ $isAvailable ? '' : 'grayscale opacity-70' }}">

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('products.show', $item->product->slug) }}"
                                class="truncate font-serif text-sm font-semibold text-[#2f2118] hover:text-[#593822]">
                                {{ $item->product->name }}
                            </a>
                            @if(! $isAvailable)
                                <span class="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700">Habis</span>
                            @endif
                        </div>
                        <p class="text-xs text-[#6f5d50]">
                            {{ $item->variant?->name ?? 'Reguler' }} &middot; Rp {{ number_format($item->unitPrice(), 0, ',', '.') }}
                        </p>
                        @if($item->custom_note)
                            <p class="mt-0.5 text-[11px] font-medium text-[#936b49]">Tulisan: "{{ $item->custom_note }}"</p>
                        @endif
                        @if(! $isAvailable && $isChecked)
                            <p class="mt-1 text-[10px] font-semibold text-red-600">Stok habis — batalkan centang atau hapus.</p>
                        @endif

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <div class="inline-flex items-center rounded-lg border border-[#d9c8b4] bg-white">
                                <form method="POST" action="{{ route('cart.items.update', $item) }}" data-ajax-cart-form>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="from_drawer" value="1">
                                    <input type="hidden" name="quantity" value="{{ max(0, $item->quantity - 1) }}">
                                    <button type="submit" class="px-2.5 py-1 text-xs font-bold text-[#593822] hover:bg-[#f7ebd5]">&minus;</button>
                                </form>
                                <span class="px-2 text-xs font-bold">{{ $item->quantity }}</span>
                                <form method="POST" action="{{ route('cart.items.update', $item) }}" data-ajax-cart-form>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="from_drawer" value="1">
                                    <input type="hidden" name="quantity" value="{{ min(50, $item->quantity + 1) }}">
                                    <button type="submit" @disabled($item->quantity >= 50)
                                        class="px-2.5 py-1 text-xs font-bold text-[#593822] transition hover:bg-[#f7ebd5] disabled:cursor-not-allowed disabled:opacity-40">+</button>
                                </form>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <span class="text-xs font-bold text-[#593822]">Rp {{ number_format($item->lineSubtotal(), 0, ',', '.') }}</span>
                                <form method="POST" action="{{ route('cart.items.destroy', $item) }}" data-ajax-cart-form>
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="from_drawer" value="1">
                                    <button type="submit" class="text-[11px] font-bold text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="flex h-full flex-col items-center justify-center py-12 text-center">
            <div class="text-[#b5aba2]">
                <svg class="mx-auto h-16 w-16" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <p class="mt-3 text-sm font-medium text-[#9e948b]">Keranjang Kosong</p>
        </div>
    @endif
</div>

<div class="border-t border-[#efe2ce] bg-white px-4 py-4 sm:px-6 sm:py-5">
    @if($cart && $cart->items->isNotEmpty())
        <div class="mb-2.5 flex items-center justify-between gap-2">
            <span class="text-xs font-medium text-[#6f5d50]">
                Subtotal terpilih (<span data-cart-selected-qty>{{ $cartSelectedQty }}</span> item)
            </span>
            <span data-cart-selected-subtotal class="shrink-0 whitespace-nowrap text-base font-bold text-[#593822]">
                Rp {{ number_format($cartSelectedSubtotal, 0, ',', '.') }}
            </span>
        </div>

        <div data-cart-selection-note
            class="mb-3.5 rounded-xl px-3 py-2 text-[11px] {{ $cartSelectedProductsCount === 0 ? 'bg-amber-50 font-medium text-amber-800' : ($cartUnselectedProductsCount > 0 ? 'bg-[#fcf3e3] text-[#6f5d50]' : 'hidden') }}">
            @if($cartSelectedProductsCount === 0)
                Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.
            @elseif($cartUnselectedProductsCount > 0)
                {{ $cartUnselectedProductsCount }} produk lainnya tidak dicentang &amp; akan tetap tersimpan di keranjang.
            @endif
        </div>

        @if(auth()->check() && ! auth()->user()->hasVerifiedEmail())
            <div class="mb-3 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-[11px] text-amber-900">
                Email belum diverifikasi. <a href="{{ route('verification.notice') }}" class="font-bold text-[#593822] underline">Verifikasi dulu</a> agar bisa checkout.
            </div>
        @endif

        <div class="space-y-2.5">
            <a href="{{ route('cart.index') }}" class="btn-kelana-outline w-full text-xs">
                Lihat Keranjang
            </a>
            <a href="{{ route('checkout.index') }}"
                data-cart-checkout-btn
                data-selected-count="{{ $cartSelectedProductsCount }}"
                class="btn-kelana-primary w-full text-xs uppercase {{ $cartSelectedProductsCount === 0 ? 'opacity-50 cursor-not-allowed' : '' }}">
                <span>Beli Sekarang</span>
                <span data-cart-checkout-count class="{{ $cartSelectedProductsCount > 0 ? '' : 'hidden' }}">({{ $cartSelectedQty }})</span>
            </a>
        </div>
    @else
        <div class="space-y-2.5">
            <a href="{{ route('products.index') }}" class="btn-kelana-outline w-full text-xs">
                Lanjut Belanja
            </a>
            <a href="{{ route('products.index') }}" class="btn-kelana-primary w-full text-xs uppercase">
                Jelajahi Produk
            </a>
        </div>
    @endif
</div>
