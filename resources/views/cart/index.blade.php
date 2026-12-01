@extends('layouts.app')

@section('title', 'Keranjang Belanja — Brownies Kelana')

@section('content')
    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="font-serif text-3xl font-bold text-[#593822]">Keranjang Belanja</h1>
        <p class="mt-1 text-xs text-[#6f5a4a]">Centang produk yang ingin kamu checkout sekarang. Produk yang tidak dicentang akan tetap tersimpan di keranjang.</p>

        <div id="cart-page-content" data-has-cart-page="1">
            @include('cart.partials.cart-content', ['cart' => $cart])
        </div>

        {{-- Rekomendasi Tambahan Menu --}}
        @if($recommendedProducts->isNotEmpty())
            <div class="mt-14">
                <h2 class="font-serif text-xl font-bold text-[#593822]">Sempurnakan Pesananmu</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($recommendedProducts as $rec)
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#efe2ce] bg-white p-3 shadow-xs">
                            <a href="{{ route('products.show', $rec->slug) }}" class="flex min-w-0 items-center gap-3">
                                <img src="{{ $rec->primaryImageUrl() }}" alt="{{ $rec->name }}" class="h-14 w-14 shrink-0 rounded-xl object-cover">
                                <div class="min-w-0">
                                    <p class="truncate font-serif text-xs font-semibold text-[#2f2118]">{{ $rec->name }}</p>
                                    <p class="text-xs font-semibold text-[#593822]">Rp {{ number_format($rec->base_price, 0, ',', '.') }}</p>
                                </div>
                            </a>
                            <form method="POST" action="{{ route('cart.items.store') }}" data-ajax-cart-form data-open-drawer-on-add="1">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $rec->id }}">
                                <input type="hidden" name="product_variant_id" value="{{ $rec->variants->first()?->id }}">
                                <button type="submit" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#a67251] text-sm font-bold text-white hover:bg-[#593822]">+</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
@endsection
