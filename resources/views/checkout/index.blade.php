@extends('layouts.app')

@section('title', 'Checkout Pesanan — Brownies Kelana')

@section('content')
    @php
        $defaultCheckoutTab = 'buyer';
        $buyerStepFields = [
            'customer_name',
            'customer_email',
            'customer_phone',
            'customer_secondary_phone',
            'recipient_name',
            'recipient_phone',
            'recipient_secondary_phone',
            'delivery_type',
            'delivery_address',
            'delivery_address_detail',
            'maps_url',
            'shipping_zone_id',
            'pickup_location_id',
            'delivery_latitude',
            'delivery_longitude',
        ];
        if (! $errors->hasAny($buyerStepFields) && $errors->hasAny(['scheduled_date', 'scheduled_time_slot', 'customer_note', 'payment_method'])) {
            $defaultCheckoutTab = 'schedule';
        }

        $initialDateLabel = $defaultAvailableDay
            ? \Carbon\Carbon::parse(old('scheduled_date', $defaultAvailableDay['date']))->locale('id')->isoFormat('dddd, D MMMM YYYY')
            : 'Belum dipilih';
        $initialSlot = old('scheduled_time_slot', ($storeSetting->delivery_slots ?? ['09.00-11.00 WIB'])[0] ?? '09.00-11.00 WIB');
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('cart.index') }}" aria-label="Kembali ke Keranjang"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#8f6743]/50 bg-white text-[#593822] transition hover:bg-[#f7ebd5]">
                    &larr;
                </a>
                <div>
                    <h1 class="font-serif text-xl font-bold text-[#593822] sm:text-2xl">Checkout Pesanan</h1>
                    <p class="text-[11px] text-[#6f5a4a]">Ringkas dalam 2 langkah cepat: data pengiriman lalu jadwal &amp; pembayaran.</p>
                </div>
            </div>

            <span class="rounded-full border border-[#d9c8b4] bg-white px-3 py-1 text-[11px] font-bold text-[#593822]">
                Langkah <span id="checkout-step-counter">1</span> dari 2
            </span>
        </div>

        <nav data-checkout-breadcrumbs data-default-tab="{{ $defaultCheckoutTab }}"
            aria-label="Tahapan Checkout"
            class="mb-5 flex flex-wrap items-center justify-start gap-1.5 rounded-2xl border border-[#d9c8b4] bg-white/95 p-2 shadow-xs sm:gap-3">
            <a href="{{ route('cart.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap text-[#6f5a4a] transition hover:bg-[#f7ebd5] hover:text-[#593822] sm:px-3">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-700">&#10003;</span>
                <span>Keranjang</span>
            </a>

            <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>

            <button type="button" data-checkout-tab="buyer" data-step-number="1"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">1</span>
                <span>Pemesan &amp; Pengiriman</span>
            </button>

            <svg class="hidden h-3.5 w-3.5 shrink-0 text-[#8f7968] sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>

            <button type="button" data-checkout-tab="schedule" data-step-number="2"
                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-xs font-bold whitespace-nowrap transition sm:px-3">
                <span class="step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold">2</span>
                <span>Jadwal &amp; Pembayaran</span>
            </button>
        </nav>

        <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" novalidate class="grid items-start gap-5 lg:grid-cols-12">
            @csrf

            <div class="lg:col-span-7">

                <div data-checkout-panel="buyer" class="kelana-card">
                    <div class="kelana-card-header flex items-center justify-between gap-3">
                        <span>1. Pemesan, Penerima &amp; Pengiriman</span>
                        <span class="shrink-0 whitespace-nowrap text-[11px] font-normal text-[#f7ebd5]">Langkah 1/2</span>
                    </div>

                    <div class="space-y-4 p-5">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wide text-[#593822]">Data Pemesan</h2>
                            <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="customer_name" class="kelana-label">Nama Pemesan *</label>
                                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $user->name) }}" required class="kelana-input py-2 text-xs">
                                    @error('customer_name') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="customer_email" class="kelana-label">Email *</label>
                                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $user->email) }}" required class="kelana-input py-2 text-xs">
                                    @error('customer_email') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="customer_phone" class="kelana-label">No HP/Telepon *</label>
                                    <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone', $user->phone) }}" required class="kelana-input py-2 text-xs">
                                    @error('customer_phone') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="customer_secondary_phone" class="kelana-label">No HP/Telepon 2 (Opsional)</label>
                                    <input id="customer_secondary_phone" name="customer_secondary_phone" type="text" value="{{ old('customer_secondary_phone', $user->secondary_phone) }}" placeholder="Belum diisi" class="kelana-input py-2 text-xs">
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-[#efe2ce] pt-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-xs font-bold uppercase tracking-wide text-[#593822]" id="recipient-heading">Informasi Penerima / Pengambil</h2>
                                <button type="button" id="copy-customer-to-recipient" class="text-xs font-bold text-[#8f6743] hover:text-[#593822] hover:underline">
                                    Samakan dengan data pemesan
                                </button>
                            </div>

                            <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="recipient_name" class="kelana-label">Nama Penerima *</label>
                                    <input id="recipient_name" name="recipient_name" type="text" value="{{ old('recipient_name', $user->name) }}" required class="kelana-input py-2 text-xs">
                                    @error('recipient_name') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="recipient_phone" class="kelana-label">No HP/Telepon penerima *</label>
                                    <input id="recipient_phone" name="recipient_phone" type="text" value="{{ old('recipient_phone', $user->phone) }}" required class="kelana-input py-2 text-xs">
                                    @error('recipient_phone') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="recipient_secondary_phone" class="kelana-label">No HP/Telepon kedua penerima (opsional)</label>
                                    <input id="recipient_secondary_phone" name="recipient_secondary_phone" type="text" value="{{ old('recipient_secondary_phone', $user->secondary_phone) }}" placeholder="Belum diisi" class="kelana-input py-2 text-xs">
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-[#efe2ce] pt-4">
                            <h2 class="text-xs font-bold uppercase tracking-wide text-[#593822]">Metode Pengiriman &amp; Alamat</h2>
                            @error('delivery_type') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-2.5 grid gap-3 sm:grid-cols-2 border-b border-[#efe2ce] pb-4">
                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#d9c8b4] bg-[#fcf3e3]/60 px-3.5 py-2.5 transition hover:border-[#593822]">
                                    <input type="radio" name="delivery_type" value="delivery" class="delivery-type-radio h-4 w-4 text-[#593822] focus:ring-[#a4804f]"
                                        {{ old('delivery_type', 'delivery') === 'delivery' ? 'checked' : '' }}>
                                    <div>
                                        <span class="block text-xs font-bold text-[#2f2118]">Kirim ke alamat</span>
                                        <span class="block text-[10px] text-[#6f5a4a]">Diantar langsung ke alamat tujuan</span>
                                    </div>
                                </label>

                                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-[#d9c8b4] bg-[#fcf3e3]/60 px-3.5 py-2.5 transition hover:border-[#593822]">
                                    <input type="radio" name="delivery_type" value="pickup" class="delivery-type-radio h-4 w-4 text-[#593822] focus:ring-[#a4804f]"
                                        {{ old('delivery_type') === 'pickup' ? 'checked' : '' }}>
                                    <div>
                                        <span class="block text-xs font-bold text-[#593822]">Ambil sendiri (pick-up)</span>
                                        <span class="block text-[10px] text-emerald-700 font-semibold">Gratis ongkos kirim (Rp 0)</span>
                                    </div>
                                </label>
                            </div>

                            <div id="delivery-section" class="mt-4 space-y-3 {{ old('delivery_type', 'delivery') === 'pickup' ? 'hidden' : '' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs text-[#6f5a4a]">
                                        @if($storeSetting->shipping_method === 'distance')
                                            Tarif jarak: <strong>Rp {{ number_format($storeSetting->distance_base_fee, 0, ',', '.') }}</strong> ({{ (float) $storeSetting->distance_base_km }} km pertama) + Rp {{ number_format($storeSetting->distance_per_km_fee, 0, ',', '.') }}/km.
                                        @elseif($storeSetting->shipping_method === 'zone')
                                            Pilih zona pengiriman sesuai kecamatan alamat tujuan.
                                        @else
                                            Ongkir flat aktif: <strong>Rp {{ number_format($storeSetting->flat_shipping_fee, 0, ',', '.') }}</strong> untuk seluruh area layanan.
                                        @endif
                                    </p>
                                </div>

                                @if($storeSetting->shipping_method === 'zone')
                                    <div>
                                        <label for="shipping_zone_id" class="kelana-label">Zona Pengiriman *</label>
                                        <select id="shipping_zone_id" name="shipping_zone_id" class="kelana-input py-2 text-xs">
                                            @foreach($shippingZones as $zone)
                                                <option value="{{ $zone->id }}" data-fee="{{ $zone->fee }}" {{ old('shipping_zone_id') == $zone->id ? 'selected' : '' }}>
                                                    {{ $zone->name }} ({{ $zone->area_description }}) — Rp {{ number_format($zone->fee, 0, ',', '.') }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('shipping_zone_id') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                @endif

                                @if($userAddresses->isNotEmpty())
                                    <div class="rounded-xl border border-[#efe2ce] bg-[#fcf3e3] px-3 py-2 text-xs">
                                        <label for="saved_address_selector" class="kelana-label mb-1 text-[11px] font-bold text-[#593822]">Isi cepat dari Buku Alamat:</label>
                                        <select id="saved_address_selector" class="kelana-input bg-white py-1.5 text-xs">
                                            <option value="">-- Pilih Buku Alamat Anda --</option>
                                            @foreach($userAddresses as $addr)
                                                <option value="{{ $addr->id }}"
                                                    data-address="{{ $addr->full_address }}"
                                                    data-detail="{{ $addr->location_notes }}"
                                                    data-maps-url="{{ $addr->maps_url }}"
                                                    data-recipient="{{ $addr->recipient_name }}"
                                                    data-phone="{{ $addr->recipient_phone }}"
                                                    data-lat="{{ $addr->latitude }}"
                                                    data-lng="{{ $addr->longitude }}">
                                                    {{ $addr->label }} &middot; {{ $addr->recipient_name }} ({{ \Illuminate\Support\Str::limit($addr->full_address, 45) }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                @if(!empty($googleMapsApiKey))
                                    <div class="rounded-xl border border-[#efe2ce] bg-[#fcf3e3]/50 p-3">
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <label for="checkout-location-search" class="text-xs font-bold text-[#593822]">Cari Lokasi &amp; Titik Google Maps</label>
                                            <button type="button" id="btn-locate-me" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#8f6743] hover:underline">
                                                <span>&bull; Lokasi Saya Saat Ini</span>
                                            </button>
                                        </div>
                                        <div class="relative mb-2">
                                            <div class="flex gap-2">
                                                <input id="checkout-location-search" type="text" autocomplete="off"
                                                    placeholder="Ketik nama jalan, perumahan, atau patokan (mis: Alun-Alun Sidoarjo / Jl. Pulosari Surabaya)..."
                                                    class="kelana-input flex-1 bg-white py-2 text-xs">
                                                <button type="button" id="btn-search-location"
                                                    class="btn-kelana-primary shrink-0 rounded-xl px-4 py-2 text-xs font-bold">
                                                    Cari
                                                </button>
                                            </div>
                                            <div id="checkout-search-results"
                                                class="hidden absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto divide-y divide-[#f2e8da] rounded-xl border border-[#d9c8b4] bg-white shadow-lg"></div>
                                            <p id="google-maps-status-note" class="mt-1 hidden text-[11px] text-amber-700"></p>
                                        </div>
                                        <div id="google-checkout-map" class="h-52 w-full rounded-lg border border-[#e8decb] bg-gray-100"></div>

                                        {{-- Preview Alamat Titik Terpilih + Tombol OK Otomatis Isi Alamat --}}
                                        <div id="map-picked-preview-box" class="mt-2.5 hidden rounded-xl border border-[#d9c8b4] bg-white p-3 text-xs shadow-2xs">
                                            <div class="flex flex-col justify-between gap-2.5 sm:flex-row sm:items-center">
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-[10px] font-bold tracking-wide text-[#8f6743] uppercase">Alamat Titik Terpilih</p>
                                                    <p id="map-picked-address-text" class="mt-0.5 leading-snug font-semibold text-[#2f2118]">-</p>
                                                </div>
                                                <button type="button" id="btn-confirm-map-address"
                                                    class="btn-kelana-primary shrink-0 rounded-xl px-4 py-2 text-xs font-bold">
                                                    OK, Gunakan Alamat Ini
                                                </button>
                                            </div>
                                        </div>

                                        <p class="mt-1.5 text-[10px] text-[#6f5a4a]">Cari nama lokasi lalu geser penanda merah hingga pas, kemudian klik <strong>OK, Gunakan Alamat Ini</strong> untuk mengisi kolom alamat otomatis.</p>
                                    </div>
                                @endif

                                <div>
                                    <label for="delivery_address" class="kelana-label">Alamat pengiriman lengkap *</label>
                                    <textarea id="delivery_address" name="delivery_address" rows="2" {{ old('delivery_type', 'delivery') === 'delivery' ? 'required' : '' }}
                                        placeholder="Contoh: Jl. Diponegoro No. 45, RT 02 / RW 05, Kel. Darmo, Kec. Wonokromo, Surabaya"
                                        class="kelana-input py-2 text-xs">{{ old('delivery_address', $user->saved_address) }}</textarea>
                                    @error('delivery_address') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="delivery_address_detail" class="kelana-label">Patokan &amp; petunjuk kurir (opsional)</label>
                                        <input id="delivery_address_detail" name="delivery_address_detail" type="text" value="{{ old('delivery_address_detail', $user->saved_address_detail) }}"
                                            placeholder="Contoh: Pagar hitam samping warung kopi" class="kelana-input py-2 text-xs">
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between gap-1">
                                            <label for="maps_url" class="kelana-label">Link Google Maps (Opsional)</label>
                                            <a href="https://maps.google.com" target="_blank" rel="noopener" class="mb-1 text-[11px] font-bold text-[#593822] hover:underline">
                                                Buka Maps &nearr;
                                            </a>
                                        </div>
                                        <input id="maps_url" name="maps_url" type="url" value="{{ old('maps_url', $user->saved_maps_url) }}"
                                            placeholder="https://maps.app.goo.gl/..." class="kelana-input py-2 text-xs">
                                        @error('maps_url') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <input type="hidden" name="delivery_latitude" id="delivery_latitude" value="{{ old('delivery_latitude', $user->saved_latitude) }}">
                                <input type="hidden" name="delivery_longitude" id="delivery_longitude" value="{{ old('delivery_longitude', $user->saved_longitude) }}">
                                <input type="hidden" name="delivery_distance_km" id="delivery_distance_km" value="{{ old('delivery_distance_km') }}">

                                <div id="shipping-breakdown-card" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#efe2ce] bg-[#fcf3e3]/80 px-3.5 py-2.5 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-[#593822]" id="breakdown-service-name">{{ $storeSetting->shipping_service_name ?? 'Kurir Kelana / GoSend' }}</span>
                                        <span id="breakdown-source-badge" class="rounded-full bg-[#f4ece1] px-2 py-0.5 text-[10px] font-semibold text-[#593822]">
                                            Pengiriman Langsung
                                        </span>
                                    </div>
                                    <strong id="breakdown-fee" class="text-sm font-bold text-[#593822]">
                                        Rp {{ number_format($initialShipping['fee'], 0, ',', '.') }}
                                    </strong>
                                </div>

                                <p id="out-of-range-warning" class="hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700"></p>

                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="save_to_profile" name="save_to_profile" value="1" class="h-4 w-4 rounded text-[#593822] focus:ring-[#8f6743]" checked>
                                    <label for="save_to_profile" class="text-xs text-[#593822]">Simpan alamat ini ke profil saya untuk pesanan berikutnya</label>
                                </div>
                            </div>

                            <div id="pickup-section" class="mt-4 space-y-2.5 {{ old('delivery_type', 'delivery') === 'pickup' ? '' : 'hidden' }}">
                                <h3 class="text-xs font-bold text-[#2f2118]">Pilih Lokasi Pengambilan (Gratis Ongkir) *</h3>
                                @error('pickup_location_id') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                                <div class="grid gap-2.5">
                                    @foreach($pickupLocations as $index => $location)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="pickup_location_id" value="{{ $location->id }}" class="peer sr-only"
                                                {{ old('pickup_location_id') == $location->id || (!old('pickup_location_id') && $index === 0) ? 'checked' : '' }}>
                                            <div class="flex flex-col justify-between gap-2 rounded-xl border-2 border-[#e8decb] bg-[#fcf3e3]/60 p-3 transition peer-checked:border-[#593822] peer-checked:bg-[#f7ebd5] sm:flex-row sm:items-center">
                                                <div>
                                                    <p class="text-xs font-bold text-[#593822]">{{ $location->name }}</p>
                                                    <p class="mt-0.5 text-[11px] text-[#5e4d3e]">{{ $location->address }}</p>
                                                    @if($location->operating_info)
                                                        <p class="mt-0.5 text-[10px] font-semibold text-emerald-700">{{ $location->operating_info }}</p>
                                                    @endif
                                                </div>
                                                @if($location->maps_url)
                                                    <a href="{{ $location->maps_url }}" target="_blank" rel="noopener" onclick="event.stopPropagation();"
                                                        class="inline-flex shrink-0 items-center gap-1 text-[11px] font-bold text-[#593822] underline">
                                                        <span>Google Maps</span>
                                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                                                        </svg>
                                                    </a>
                                                @endif
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#efe2ce] pt-4">
                            <p class="text-[11px] text-[#796b62]">
                                *Pembaruan status via Dashboard, Email &amp; WhatsApp resmi.
                            </p>
                            <button type="button" data-checkout-next="schedule" class="btn-kelana-primary text-xs">
                                Lanjut: Jadwal &amp; Pembayaran &rarr;
                            </button>
                        </div>
                    </div>
                </div>

                <div data-checkout-panel="schedule" class="hidden kelana-card">
                    <div class="kelana-card-header flex items-center justify-between gap-3">
                        <span>2. Jadwal H-1, Catatan &amp; Pembayaran</span>
                        <span class="shrink-0 whitespace-nowrap text-[11px] font-normal text-[#f7ebd5]">Langkah 2/2</span>
                    </div>

                    <div class="space-y-4 p-5">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#f7ebd5] px-3.5 py-2 text-[11px] text-[#593822]">
                                <span>&#9432; Pre-order H-{{ $storeSetting->preorder_min_days }} &middot; Kuota maks <strong>{{ $storeSetting->daily_quota }} pesanan/hari</strong></span>
                                <span class="text-[#6f5a4a]">{{ $storeSetting->operatingHoursSummary() }}</span>
                            </div>

                            <input type="hidden" name="scheduled_date" id="scheduled_date_input"
                                value="{{ old('scheduled_date', $defaultAvailableDay['date'] ?? '') }}" required>
                            @error('scheduled_date') <p class="mt-2 text-[11px] font-semibold text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-3 flex flex-wrap gap-3 text-[10px] text-[#5e4d3e]">
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-[#593822]"></span> Dipilih</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm border border-[#8f6743] bg-white"></span> Tersedia</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-[#efe2ce]"></span> Tutup / Lewat</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-amber-200"></span> Libur</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-sm bg-red-200"></span> Penuh</span>
                            </div>

                            <div class="mt-2 rounded-2xl border border-[#efe2ce] bg-[#fcf3e3]/50 p-2.5">
                                <div class="grid grid-cols-5 gap-1.5 sm:grid-cols-7">
                                    @foreach($calendarDays as $day)
                                        @php
                                            $selectedDate = old('scheduled_date', $defaultAvailableDay['date'] ?? '');
                                            $isSelected = $selectedDate === $day['date'];
                                        @endphp
                                        <button type="button"
                                            data-date="{{ $day['date'] }}"
                                            data-available="{{ $day['available'] ? '1' : '0' }}"
                                            data-reason="{{ $day['reason'] }}"
                                            data-used="{{ $day['used_quota'] }}"
                                            data-remaining="{{ $day['remaining_quota'] }}"
                                            {{ $day['available'] ? '' : 'disabled' }}
                                            class="calendar-day-btn flex flex-col items-center rounded-lg border px-1 py-1.5 text-center transition
                                            @if($isSelected && $day['available'])
                                                border-[#593822] bg-[#593822] text-white shadow-xs
                                            @elseif($day['available'])
                                                border-[#d9c8b4] bg-white text-[#2f2118] hover:border-[#593822] hover:bg-[#f7ebd5]
                                            @elseif($day['status'] === 'holiday')
                                                cursor-not-allowed border-amber-200 bg-amber-50 text-amber-800
                                            @elseif($day['status'] === 'full')
                                                cursor-not-allowed border-red-200 bg-red-50 text-red-700
                                            @else
                                                cursor-not-allowed border-[#e8decb] bg-[#efe2ce]/70 text-[#8f7968]
                                            @endif">
                                            <span class="text-[9px] font-semibold uppercase">{{ $day['day_short'] }}</span>
                                            <span class="text-xs font-bold leading-tight">{{ $day['day_number'] }}</span>
                                            <span class="text-[8px] leading-tight">
                                                @if($day['is_today'])
                                                    Hari ini
                                                @elseif($day['status'] === 'holiday')
                                                    Libur
                                                @elseif($day['status'] === 'full')
                                                    Penuh
                                                @elseif($day['status'] === 'closed')
                                                    Tutup
                                                @elseif($day['available'])
                                                    Sisa {{ $day['remaining_quota'] }}
                                                @else
                                                    &mdash;
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-3 grid items-end gap-3 sm:grid-cols-2">
                                <div id="selected-date-banner" class="rounded-xl border border-[#efe2ce] bg-[#fcf3e3] px-3.5 py-2 text-xs">
                                    <p class="text-[10px] font-semibold text-[#6f5a4a]">Tanggal dipilih</p>
                                    <p class="font-bold text-[#2f2118]" id="selected-date-label">
                                        {{ $initialDateLabel }}
                                    </p>
                                    <p class="text-[10px] font-semibold text-emerald-700" id="selected-quota-label">
                                        @if($defaultAvailableDay)
                                            Terpakai: {{ $defaultAvailableDay['used_quota'] }} &middot; Sisa: {{ $defaultAvailableDay['remaining_quota'] }} pesanan
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    <label for="scheduled_time_slot" class="kelana-label">Waktu pengiriman / pengambilan *</label>
                                    <select id="scheduled_time_slot" name="scheduled_time_slot" required
                                        class="w-full rounded-xl border border-[#593822] bg-[#593822] px-3.5 py-2.5 text-xs font-bold text-white focus:outline-none">
                                        @foreach($storeSetting->delivery_slots ?? ['09.00-11.00 WIB', '13.00-15.00 WIB'] as $slot)
                                            <option value="{{ $slot }}" {{ old('scheduled_time_slot') === $slot ? 'selected' : '' }}>{{ $slot }}</option>
                                        @endforeach
                                    </select>
                                    @error('scheduled_time_slot') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-[#efe2ce] pt-4">
                            <label for="customer_note" class="kelana-label">Catatan pesanan (opsional)</label>
                            <textarea id="customer_note" name="customer_note" rows="2"
                                placeholder="Tanpa kartu ucapan. Terima kasih."
                                class="kelana-input py-2 text-xs">{{ old('customer_note', $cart->order_note) }}</textarea>
                            @error('customer_note') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="border-t border-[#efe2ce] pt-4">
                            <label class="kelana-label">Metode Pembayaran *</label>
                            @error('payment_method') <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror

                            <label class="mt-1.5 flex cursor-pointer items-center justify-between gap-3 rounded-xl border-2 border-emerald-600 bg-emerald-50/80 px-4 py-3.5 transition">
                                <div class="flex items-center gap-3">
                                    <input type="radio" name="payment_method" value="midtrans_snap" checked
                                        class="h-4 w-4 text-emerald-600 focus:ring-emerald-500">
                                    <span class="inline-flex h-7 w-14 shrink-0 items-center justify-center rounded-lg bg-[#002855] px-1.5 text-[10px] font-extrabold tracking-tight text-white">
                                        QRIS
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-[#2f2118]">QRIS Midtrans (Otomatis)</p>
                                        <p class="text-[11px] text-[#5e4d3e]">Mendukung semua aplikasi bank &amp; e-wallet berlogo QRIS (BCA, Mandiri, BRI, BNI, GoPay, ShopeePay, DANA, OVO, LinkAja)</p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold text-white">
                                    Dipilih
                                </span>
                            </label>

                            <div class="mt-3 rounded-xl border border-[#efe2ce] bg-[#fdfbf6] p-3 text-[11px] leading-relaxed text-[#5e4d3e]">
                                <p class="font-bold text-[#593822]">Pembayaran instan via QRIS Midtrans:</p>
                                <p class="mt-1">
                                    Setelah klik <strong>Bayar Sekarang</strong>, kode QRIS dari Midtrans langsung ditampilkan untuk di-scan. Status pembayaran terkonfirmasi otomatis real-time — <strong>tidak perlu unggah bukti transfer manual</strong>.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#efe2ce] pt-4">
                            <button type="button" data-checkout-prev="buyer" class="btn-kelana-outline text-xs">&larr; Kembali</button>
                            <button type="submit" id="checkout-step-submit-btn"
                                class="btn-kelana-caramel text-xs sm:text-sm">
                                BAYAR SEKARANG &middot; <span data-checkout-total-text>Rp {{ number_format($selectedSubtotal + $initialShipping['fee'], 0, ',', '.') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pemesanan Sticky, Preview Pilihan & Tombol Bayar --}}
            <div class="space-y-4 lg:col-span-5 lg:sticky lg:top-24">
                <div class="kelana-card">
                    <div class="kelana-card-header flex items-center justify-between">
                        <span>Ringkasan Pemesanan</span>
                        <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-white">{{ $selectedItems->count() }} produk</span>
                    </div>
                    <div class="p-4 sm:p-5">
                        <div class="max-h-36 space-y-2.5 overflow-y-auto border-b border-[#efe2ce] pb-3 text-xs pr-1">
                            @foreach($selectedItems as $item)
                                <div class="flex justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-[#2f2118]">{{ $item->quantity }}&times; {{ $item->product->name }}</p>
                                        <p class="text-[11px] text-[#796b62]">{{ $item->variant?->name ?? 'Reguler' }}</p>
                                        @if($item->custom_note)
                                            <p class="text-[10px] text-[#8f6743]">Tulisan: "{{ $item->custom_note }}"</p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 font-bold text-[#593822]">Rp {{ number_format($item->lineSubtotal(), 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if($unselectedCount > 0)
                            <div class="mt-3 rounded-xl border border-[#efe2ce] bg-[#fcf3e3] px-3 py-2 text-[11px] text-[#6f5d50]">
                                {{ $unselectedCount }} produk lainnya yang tidak dipilih akan tetap tersimpan aman di keranjangmu.
                            </div>
                        @endif

                        {{-- Preview Ringkas Data Langkah Checkout --}}
                        <div class="mt-3 space-y-1.5 rounded-xl border border-[#efe2ce] bg-[#fdfbf6] px-3 py-2.5 text-[11px] text-[#5e4d3e]">
                            <div class="flex justify-between gap-2">
                                <span class="text-[#796b62]">Penerima:</span>
                                <strong id="preview-recipient-name" class="truncate text-right text-[#2f2118]">{{ old('recipient_name', $user->name) }}</strong>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-[#796b62]">Metode:</span>
                                <strong id="preview-delivery-type" class="text-right text-[#2f2118]">{{ old('delivery_type', 'delivery') === 'pickup' ? 'Ambil sendiri (pick-up)' : 'Kirim ke alamat' }}</strong>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-[#796b62]">Jadwal:</span>
                                <strong id="preview-schedule" class="text-right text-[#2f2118]">{{ $initialDateLabel }} &middot; {{ $initialSlot }}</strong>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1.5 border-b border-[#efe2ce] pb-3 text-xs">
                            <div class="flex justify-between gap-3 text-[#5e4d3e]">
                                <span>Total Harga</span>
                                <span class="shrink-0 whitespace-nowrap font-bold text-[#2f2118]">Rp {{ number_format($selectedSubtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between gap-3 text-[#5e4d3e]">
                                <span id="summary-shipping-label" class="min-w-0">{{ $initialShipping['label'] }}</span>
                                <span class="shrink-0 whitespace-nowrap font-bold text-[#2f2118]" id="summary-shipping-fee">Rp {{ number_format($initialShipping['fee'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-[#2f2118]">Total Bayar</span>
                            <span id="summary-total-amount" class="text-xl font-bold text-[#593822]">
                                Rp {{ number_format($selectedSubtotal + $initialShipping['fee'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-[#d9c8b4] bg-[#f7ebd5] px-4 py-2.5 text-[11px] leading-relaxed text-[#593822]">
                    &#9432; Batas pembayaran <strong>{{ $storeSetting->payment_timeout_minutes }} menit</strong> setelah pesanan dibuat.
                </div>

                <button type="submit" id="checkout-submit-btn"
                    class="w-full rounded-xl bg-[#a4804f] py-3.5 text-center text-sm font-bold text-white shadow-xs transition hover:bg-[#8d6c40] disabled:cursor-not-allowed disabled:opacity-50">
                    BAYAR &middot; <span id="submit-btn-total">Rp {{ number_format($selectedSubtotal + $initialShipping['fee'], 0, ',', '.') }}</span>
                </button>
                <p class="text-center text-[10px] text-[#796b62]">
                    Dengan melanjutkan, kamu menyetujui jadwal dan rincian pesanan di atas.
                </p>
            </div>
        </form>

        <div class="mt-6">
            @include('partials.customer-help-banner')
        </div>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const subtotal = {{ (int) $selectedSubtotal }};
                const checkShippingUrl = @json(route('checkout.check-shipping'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

                const checkoutForm = document.getElementById('checkout-form');
                const deliverySection = document.getElementById('delivery-section');
                const pickupSection = document.getElementById('pickup-section');
                const shippingLabelEl = document.getElementById('summary-shipping-label');
                const shippingFeeEl = document.getElementById('summary-shipping-fee');
                const totalAmountEl = document.getElementById('summary-total-amount');
                const submitBtnTotalEl = document.getElementById('submit-btn-total');
                const stepSubmitBtnTotalEls = document.querySelectorAll('[data-checkout-total-text]');
                const submitBtn = document.getElementById('checkout-submit-btn');
                const stepSubmitBtn = document.getElementById('checkout-step-submit-btn');
                const outOfRangeWarn = document.getElementById('out-of-range-warning');
                const latInput = document.getElementById('delivery_latitude');
                const lngInput = document.getElementById('delivery_longitude');
                const distInput = document.getElementById('delivery_distance_km');
                const addressInput = document.getElementById('delivery_address');
                const addressDetailInput = document.getElementById('delivery_address_detail');
                const mapsUrlInput = document.getElementById('maps_url');

                const breakdownServiceName = document.getElementById('breakdown-service-name');
                const breakdownSourceBadge = document.getElementById('breakdown-source-badge');
                const breakdownFee = document.getElementById('breakdown-fee');

                const previewRecipientEl = document.getElementById('preview-recipient-name');
                const previewDeliveryEl = document.getElementById('preview-delivery-type');
                const previewScheduleEl = document.getElementById('preview-schedule');

                const formatRp = (num) => 'Rp ' + parseInt(num || 0, 10).toLocaleString('id-ID');

                const searchLocationInput = document.getElementById('checkout-location-search');
                searchLocationInput?.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    }
                });

                const breadcrumbNav = document.querySelector('[data-checkout-breadcrumbs]');
                const stepButtons = Array.from(document.querySelectorAll('[data-checkout-tab]'));
                const stepPanels = Array.from(document.querySelectorAll('[data-checkout-panel]'));
                const stepCounterEl = document.getElementById('checkout-step-counter');
                const stepOrder = ['buyer', 'schedule'];
                let activeStep = breadcrumbNav?.dataset.defaultTab || 'buyer';

                const isStepValid = (stepName, showNotice = false) => {
                    const fail = (message, focusEl) => {
                        if (showNotice && typeof window.showToast === 'function') {
                            window.showToast('warning', message);
                        }
                        if (focusEl && typeof focusEl.focus === 'function') {
                            setTimeout(() => focusEl.focus(), 60);
                        }
                        return false;
                    };

                    if (stepName === 'buyer') {
                        const custName = document.getElementById('customer_name');
                        const custEmail = document.getElementById('customer_email');
                        const custPhone = document.getElementById('customer_phone');
                        const recName = document.getElementById('recipient_name');
                        const recPhone = document.getElementById('recipient_phone');

                        if (!custName?.value.trim()) return fail('Nama pemesan wajib diisi.', custName);
                        if (!custEmail?.value.trim() || !custEmail.checkValidity()) return fail('Masukkan format email pemesan yang valid.', custEmail);
                        if (!custPhone?.value.trim()) return fail('Nomor HP/Telepon pemesan wajib diisi.', custPhone);
                        if (!recName?.value.trim()) return fail('Nama penerima atau pengambil wajib diisi.', recName);
                        if (!recPhone?.value.trim()) return fail('Nomor HP/Telepon penerima wajib diisi.', recPhone);

                        const deliveryType = document.querySelector('.delivery-type-radio:checked')?.value || 'delivery';
                        if (deliveryType === 'delivery') {
                            if (!addressInput?.value.trim()) {
                                return fail('Alamat pengiriman lengkap wajib diisi.', addressInput);
                            }
                            if (submitBtn?.disabled && outOfRangeWarn && !outOfRangeWarn.classList.contains('hidden')) {
                                return fail(outOfRangeWarn.textContent.trim(), addressInput);
                            }
                        } else {
                            const selectedPickup = document.querySelector('input[name="pickup_location_id"]:checked');
                            if (!selectedPickup) {
                                return fail('Pilih salah satu lokasi pick-up terlebih dahulu.');
                            }
                        }
                        return true;
                    }

                    if (stepName === 'schedule') {
                        const dateVal = document.getElementById('scheduled_date_input')?.value;
                        const slotVal = document.getElementById('scheduled_time_slot')?.value;
                        const paymentVal = document.querySelector('input[name="payment_method"]:checked')?.value
                            || document.querySelector('input[name="payment_method"]')?.value;
                        if (!dateVal) return fail('Pilih tanggal pengiriman atau pengambilan H-1.');
                        if (!slotVal) return fail('Pilih slot waktu pengiriman atau pengambilan.', document.getElementById('scheduled_time_slot'));
                        if (!paymentVal) return fail('Pilih metode pembayaran terlebih dahulu.');
                        return true;
                    }

                    return true;
                };

                const switchCheckoutStep = (targetStep) => {
                    if (!stepOrder.includes(targetStep)) return;
                    activeStep = targetStep;
                    const activeIdx = stepOrder.indexOf(targetStep);

                    if (stepCounterEl) {
                        stepCounterEl.textContent = String(activeIdx + 1);
                    }

                    stepButtons.forEach((btn) => {
                        const name = btn.getAttribute('data-checkout-tab');
                        const idx = stepOrder.indexOf(name);
                        const isActive = name === targetStep;
                        const isCompleted = idx < activeIdx && isStepValid(name, false);

                        btn.classList.toggle('bg-[#593822]', isActive);
                        btn.classList.toggle('text-white', isActive);
                        btn.classList.toggle('shadow-xs', isActive);
                        btn.classList.toggle('text-[#593822]', !isActive);
                        btn.classList.toggle('hover:bg-[#f7ebd5]', !isActive);

                        const badge = btn.querySelector('.step-num');
                        if (badge) {
                            if (isActive) {
                                badge.className = 'step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/20 text-[11px] font-bold text-white';
                                badge.textContent = btn.dataset.stepNumber || String(idx + 1);
                            } else if (isCompleted) {
                                badge.className = 'step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-bold text-emerald-700';
                                badge.textContent = '\u2713';
                            } else {
                                badge.className = 'step-num flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#e8decb] text-[11px] font-bold text-[#593822]';
                                badge.textContent = btn.dataset.stepNumber || String(idx + 1);
                            }
                        }
                    });

                    stepPanels.forEach((panel) => {
                        const isMatch = panel.getAttribute('data-checkout-panel') === targetStep;
                        panel.classList.toggle('hidden', !isMatch);
                    });
                };

                stepButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        switchCheckoutStep(btn.getAttribute('data-checkout-tab'));
                    });
                });

                document.querySelectorAll('[data-checkout-next]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const nextStep = btn.getAttribute('data-checkout-next');
                        if (isStepValid(activeStep, true)) {
                            switchCheckoutStep(nextStep);
                        }
                    });
                });

                document.querySelectorAll('[data-checkout-prev]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        switchCheckoutStep(btn.getAttribute('data-checkout-prev'));
                    });
                });

                switchCheckoutStep(activeStep);

                checkoutForm?.addEventListener('submit', (event) => {
                    for (const stepName of stepOrder) {
                        if (!isStepValid(stepName, false)) {
                            event.preventDefault();
                            switchCheckoutStep(stepName);
                            isStepValid(stepName, true);
                            return;
                        }
                    }
                });

                // Sinkronisasi preview ringkas di panel kanan
                const syncLivePreviews = () => {
                    const recInput = document.getElementById('recipient_name');
                    if (previewRecipientEl && recInput) {
                        previewRecipientEl.textContent = recInput.value.trim() || '-';
                    }
                    const deliveryType = document.querySelector('.delivery-type-radio:checked')?.value || 'delivery';
                    if (previewDeliveryEl) {
                        previewDeliveryEl.textContent = deliveryType === 'pickup' ? 'Ambil sendiri (pick-up)' : 'Kirim ke alamat';
                    }
                    const dateText = document.getElementById('selected-date-label')?.textContent.trim() || '';
                    const slotText = document.getElementById('scheduled_time_slot')?.value || '';
                    if (previewScheduleEl) {
                        previewScheduleEl.textContent = [dateText, slotText].filter(Boolean).join(' · ');
                    }
                };

                document.getElementById('recipient_name')?.addEventListener('input', syncLivePreviews);
                document.getElementById('scheduled_time_slot')?.addEventListener('change', syncLivePreviews);

                // 1. Fungsi Cek & Perhitungan Ongkir Otoritatif via Server
                const updateShippingSummary = async () => {
                    const deliveryType = document.querySelector('.delivery-type-radio:checked')?.value || 'delivery';
                    const zoneSelect = document.getElementById('shipping_zone_id');
                    const selectedPickupRadio = document.querySelector('input[name="pickup_location_id"]:checked');
                    const pickupLocationId = selectedPickupRadio ? selectedPickupRadio.value : null;

                    if (addressInput) {
                        addressInput.required = deliveryType === 'delivery';
                    }
                    syncLivePreviews();

                    const payload = {
                        delivery_type: deliveryType,
                        pickup_location_id: pickupLocationId,
                        shipping_zone_id: zoneSelect ? zoneSelect.value : null,
                        maps_url: mapsUrlInput ? mapsUrlInput.value.trim() : null,
                        latitude: latInput ? latInput.value : null,
                        longitude: lngInput ? lngInput.value : null,
                    };

                    try {
                        const res = await fetch(checkShippingUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json();
                        if (!data.shipping) {
                            return;
                        }

                        const shipping = data.shipping;

                        if (distInput) {
                            distInput.value = shipping.distance_km ?? '';
                        }

                        if (breakdownServiceName && shipping.service_name) {
                            breakdownServiceName.textContent = shipping.service_name;
                        }
                        if (breakdownSourceBadge) {
                            breakdownSourceBadge.textContent = shipping.method === 'pickup' ? 'Ambil Sendiri' : 'Pengiriman Langsung';
                        }
                        if (breakdownFee) {
                            breakdownFee.textContent = formatRp(shipping.fee);
                        }

                        const formattedTotal = formatRp(subtotal + shipping.fee);
                        if (shippingLabelEl) shippingLabelEl.textContent = shipping.label;
                        if (shippingFeeEl) shippingFeeEl.textContent = formatRp(shipping.fee);
                        if (totalAmountEl) totalAmountEl.textContent = formattedTotal;
                        if (submitBtnTotalEl) {
                            submitBtnTotalEl.textContent = formattedTotal;
                        }
                        stepSubmitBtnTotalEls.forEach((el) => {
                            el.textContent = formattedTotal;
                        });

                        if (shipping.within_range) {
                            if (outOfRangeWarn) outOfRangeWarn.classList.add('hidden');
                            if (submitBtn) submitBtn.disabled = false;
                            if (stepSubmitBtn) stepSubmitBtn.disabled = false;
                        } else {
                            if (outOfRangeWarn) {
                                outOfRangeWarn.textContent = shipping.label + '. Silakan pilih titik lokasi lebih dekat atau pilih Ambil Sendiri (Pick-up).';
                                outOfRangeWarn.classList.remove('hidden');
                            }
                            if (submitBtn) submitBtn.disabled = true;
                            if (stepSubmitBtn) stepSubmitBtn.disabled = true;
                        }
                    } catch (err) {
                        console.error('Gagal memperbarui kalkulasi ongkir:', err);
                    }
                };

                window.triggerCheckoutShippingUpdate = updateShippingSummary;

                // Toggle Kirim ke Alamat vs Pickup
                document.querySelectorAll('.delivery-type-radio').forEach((radio) => {
                    radio.addEventListener('change', () => {
                        if (radio.value === 'pickup' && radio.checked) {
                            deliverySection.classList.add('hidden');
                            pickupSection.classList.remove('hidden');
                        } else if (radio.value === 'delivery' && radio.checked) {
                            deliverySection.classList.remove('hidden');
                            pickupSection.classList.add('hidden');
                            if (typeof window.refreshGoogleCheckoutMap === 'function') {
                                window.refreshGoogleCheckoutMap();
                            }
                        }
                        updateShippingSummary();
                    });
                });

                document.querySelectorAll('input[name="pickup_location_id"]').forEach((radio) => {
                    radio.addEventListener('change', () => updateShippingSummary());
                });

                document.getElementById('shipping_zone_id')?.addEventListener('change', () => updateShippingSummary());
                mapsUrlInput?.addEventListener('change', () => updateShippingSummary());

                // Salin data pemesan ke penerima
                document.getElementById('copy-customer-to-recipient')?.addEventListener('click', () => {
                    document.getElementById('recipient_name').value = document.getElementById('customer_name').value;
                    document.getElementById('recipient_phone').value = document.getElementById('customer_phone').value;
                    syncLivePreviews();
                });

                // Pilih dari Buku Alamat Tersimpan
                const savedAddressSelector = document.getElementById('saved_address_selector');
                if (savedAddressSelector) {
                    savedAddressSelector.addEventListener('change', () => {
                        const opt = savedAddressSelector.options[savedAddressSelector.selectedIndex];
                        if (opt && opt.value) {
                            if (addressInput) addressInput.value = opt.dataset.address || '';
                            if (addressDetailInput && opt.dataset.detail) addressDetailInput.value = opt.dataset.detail;
                            if (mapsUrlInput && opt.dataset.mapsUrl) mapsUrlInput.value = opt.dataset.mapsUrl;
                            if (opt.dataset.recipient) document.getElementById('recipient_name').value = opt.dataset.recipient;
                            if (opt.dataset.phone) document.getElementById('recipient_phone').value = opt.dataset.phone;

                            if (latInput) latInput.value = opt.dataset.lat || '';
                            if (lngInput) lngInput.value = opt.dataset.lng || '';

                            if (typeof window.updateGoogleMapMarker === 'function' && opt.dataset.lat && opt.dataset.lng) {
                                window.updateGoogleMapMarker(parseFloat(opt.dataset.lat), parseFloat(opt.dataset.lng));
                            }

                            updateShippingSummary();
                        }
                    });
                }

                // Kalender interaktif H-1
                const scheduledDateInput = document.getElementById('scheduled_date_input');
                const selectedDateLabel = document.getElementById('selected-date-label');
                const selectedQuotaLabel = document.getElementById('selected-quota-label');

                document.querySelectorAll('.calendar-day-btn').forEach((btn) => {
                    if (btn.dataset.available !== '1') {
                        return;
                    }
                    btn.addEventListener('click', () => {
                        document.querySelectorAll('.calendar-day-btn[data-available="1"]').forEach((other) => {
                            other.classList.remove('border-[#593822]', 'bg-[#593822]', 'text-white', 'shadow-xs');
                            other.classList.add('border-[#d9c8b4]', 'bg-white', 'text-[#2f2118]');
                        });
                        btn.classList.remove('border-[#d9c8b4]', 'bg-white', 'text-[#2f2118]');
                        btn.classList.add('border-[#593822]', 'bg-[#593822]', 'text-white', 'shadow-xs');

                        scheduledDateInput.value = btn.dataset.date;
                        const parsed = new Date(btn.dataset.date + 'T00:00:00');
                        selectedDateLabel.textContent = parsed.toLocaleDateString('id-ID', {
                            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                        });
                        selectedQuotaLabel.textContent = 'Terpakai: ' + btn.dataset.used + ' · Sisa: ' + btn.dataset.remaining + ' pesanan';
                        syncLivePreviews();
                    });
                });
            });
        </script>
    @endpush

    @if(!empty($googleMapsApiKey))
        @push('scripts')
            <script>
            (() => {
                const geocodeUrl = @json(route('checkout.geocode'));
                const reverseGeocodeUrl = @json(route('checkout.reverse-geocode'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const storeLat = {{ (float) ($storeSetting->store_latitude ?? -7.372821) }};
                const storeLng = {{ (float) ($storeSetting->store_longitude ?? 112.719681) }};

                const latInput = document.getElementById('delivery_latitude');
                const lngInput = document.getElementById('delivery_longitude');
                const addressInput = document.getElementById('delivery_address');
                const mapsUrlInput = document.getElementById('maps_url');
                const searchInput = document.getElementById('checkout-location-search');
                const searchBtn = document.getElementById('btn-search-location');
                const resultsBox = document.getElementById('checkout-search-results');
                const previewBox = document.getElementById('map-picked-preview-box');
                const previewText = document.getElementById('map-picked-address-text');
                const confirmAddrBtn = document.getElementById('btn-confirm-map-address');
                const locateBtn = document.getElementById('btn-locate-me');

                let pickedResolvedAddress = '';
                let searchDebounce = null;
                let gMap = null;
                let gMarker = null;

                const escapeHtml = (str) => String(str || '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));

                const showPickedPreview = (text, isLoading = false) => {
                    if (!previewBox || !previewText) return;
                    previewBox.classList.remove('hidden');
                    previewText.textContent = text;
                    if (confirmAddrBtn) {
                        confirmAddrBtn.disabled = isLoading || !text || text.startsWith('Titik Koordinat');
                        confirmAddrBtn.textContent = 'OK, Gunakan Alamat Ini';
                    }
                };

                const formatNominatimAddress = (data) => {
                    if (!data) return '';
                    const a = data.address || {};
                    const roadLine = [a.road, a.house_number ? 'No. ' + a.house_number : ''].filter(Boolean).join(' ');
                    const areaParts = [
                        roadLine || a.residential || a.hamlet || a.neighbourhood,
                        a.village || a.suburb || a.city_district || a.town,
                        a.city || a.county || a.municipality,
                        a.state,
                        a.postcode,
                    ].filter(Boolean);
                    const unique = [];
                    areaParts.forEach((p) => {
                        if (!unique.some((u) => u.toLowerCase() === p.toLowerCase())) {
                            unique.push(p);
                        }
                    });
                    return unique.join(', ') || data.display_name || '';
                };

                const reverseGeocodeCoordinates = async (lat, lng) => {
                    showPickedPreview('Mencari nama jalan & alamat titik...', true);
                    pickedResolvedAddress = '';

                    try {
                        const res = await fetch(reverseGeocodeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ latitude: lat, longitude: lng }),
                        });
                        if (res.ok) {
                            const json = await res.json();
                            const display = json?.data?.display_name || '';
                            if (display && !display.startsWith('Titik Koordinat')) {
                                pickedResolvedAddress = display;
                                showPickedPreview(display, false);
                                return;
                            }
                        }
                    } catch {
                        // fallback ke browser Nominatim
                    }

                    try {
                        const nomUrl = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&zoom=18&addressdetails=1`;
                        const nomRes = await fetch(nomUrl, { headers: { 'Accept': 'application/json' } });
                        if (nomRes.ok) {
                            const nomData = await nomRes.json();
                            const formatted = formatNominatimAddress(nomData);
                            if (formatted) {
                                pickedResolvedAddress = formatted;
                                showPickedPreview(formatted, false);
                                return;
                            }
                        }
                    } catch {
                        // ignore
                    }

                    if (window.google?.maps?.Geocoder) {
                        const geocoder = new google.maps.Geocoder();
                        geocoder.geocode({ location: { lat, lng } }, (results, status) => {
                            if (status === 'OK' && results?.[0]?.formatted_address) {
                                pickedResolvedAddress = results[0].formatted_address;
                                showPickedPreview(pickedResolvedAddress, false);
                            } else {
                                pickedResolvedAddress = '';
                                showPickedPreview(`Titik Koordinat (${lat.toFixed(6)}, ${lng.toFixed(6)}) — ketik alamat manual bila nama jalan belum ditemukan.`, false);
                            }
                        });
                        return;
                    }

                    showPickedPreview(`Titik Koordinat (${lat.toFixed(6)}, ${lng.toFixed(6)}) — ketik alamat manual bila nama jalan belum ditemukan.`, false);
                };

                const applyCoordinate = (lat, lng, options = {}) => {
                    const { zoom = 16, prefillAddress = null, skipReverse = false } = options;
                    if (latInput) latInput.value = lat.toFixed(7);
                    if (lngInput) lngInput.value = lng.toFixed(7);
                    if (mapsUrlInput) {
                        mapsUrlInput.value = `https://maps.google.com/?q=${lat.toFixed(7)},${lng.toFixed(7)}`;
                    }

                    if (gMap && gMarker && window.google?.maps) {
                        const pos = new google.maps.LatLng(lat, lng);
                        gMarker.setPosition(pos);
                        gMap.panTo(pos);
                        if (zoom) gMap.setZoom(zoom);
                    }

                    if (typeof window.triggerCheckoutShippingUpdate === 'function') {
                        window.triggerCheckoutShippingUpdate();
                    }

                    if (prefillAddress) {
                        pickedResolvedAddress = prefillAddress;
                        showPickedPreview(prefillAddress, false);
                        return;
                    }

                    if (!skipReverse) {
                        reverseGeocodeCoordinates(lat, lng);
                    }
                };

                window.applyCheckoutMapCoordinate = applyCoordinate;

                // Konfirmasi tombol OK -> otomatis isi kolom Alamat Pengiriman Lengkap
                confirmAddrBtn?.addEventListener('click', () => {
                    const finalAddr = pickedResolvedAddress || previewText?.textContent?.trim() || '';
                    if (!finalAddr || finalAddr.startsWith('Titik Koordinat')) {
                        window.showToast?.('warning', 'Alamat belum ditemukan untuk titik ini. Silakan geser pin ke jalan terdekat atau ketik alamat manual.');
                        return;
                    }
                    if (addressInput) {
                        addressInput.value = finalAddr;
                        addressInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    confirmAddrBtn.textContent = '✓ Alamat Terisi';
                    window.showToast?.('success', 'Alamat pengiriman otomatis diisi sesuai titik peta!');
                });

                // Pencarian alamat lewat server (/checkout/geocode) + fallback langsung Photon/Nominatim
                const renderSearchResults = (items, query) => {
                    if (!resultsBox) return;
                    const seenSig = new Set();
                    const uniqueItems = (items || []).filter((item) => {
                        const sig = `${(item.title || '').trim().toLowerCase()}|${(item.description || '').trim().toLowerCase()}`;
                        if (seenSig.has(sig)) return false;
                        seenSig.add(sig);
                        return true;
                    });
                    if (uniqueItems.length === 0) {
                        resultsBox.innerHTML = `<div class="px-3.5 py-2.5 text-xs text-[#796b62]">Lokasi "${escapeHtml(query)}" tidak ditemukan. Coba tambah nama kelurahan/kota (cth: Sidoarjo / Surabaya).</div>`;
                        resultsBox.classList.remove('hidden');
                        return;
                    }

                    resultsBox.innerHTML = uniqueItems.map((item, idx) => `
                        <button type="button" data-search-pick-idx="${idx}"
                            class="flex w-full items-start gap-2.5 px-3.5 py-2.5 text-left text-xs transition hover:bg-[#fcf3e3]">
                            <span class="mt-0.5 shrink-0 text-[#8f6743]">&#128205;</span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-bold text-[#2f2118]">${escapeHtml(item.title)}</span>
                                ${item.description ? `<span class="mt-0.5 block text-[11px] text-[#6f5a4a]">${escapeHtml(item.description)}</span>` : ''}
                            </span>
                        </button>
                    `).join('');
                    resultsBox.classList.remove('hidden');

                    resultsBox.querySelectorAll('[data-search-pick-idx]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const chosen = uniqueItems[parseInt(btn.dataset.searchPickIdx, 10)];
                            if (!chosen) return;
                            resultsBox.classList.add('hidden');
                            const fullLabel = chosen.description && !chosen.description.toLowerCase().includes((chosen.title || '').toLowerCase())
                                ? `${chosen.title}, ${chosen.description}`
                                : (chosen.description || chosen.title);
                            if (searchInput) searchInput.value = fullLabel;
                            applyCoordinate(parseFloat(chosen.lat), parseFloat(chosen.lng), {
                                zoom: 16,
                                prefillAddress: fullLabel,
                            });
                        });
                    });
                };

                const searchLocations = async () => {
                    const q = searchInput?.value?.trim() || '';
                    if (q.length < 2) {
                        resultsBox?.classList.add('hidden');
                        return;
                    }

                    if (resultsBox) {
                        resultsBox.innerHTML = '<div class="px-3.5 py-2.5 text-xs text-[#6f5a4a]">Mencari lokasi...</div>';
                        resultsBox.classList.remove('hidden');
                    }

                    let items = [];
                    try {
                        const res = await fetch(geocodeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ query: q }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (Array.isArray(data?.results) && data.results.length > 0) {
                                items = data.results;
                            }
                        }
                    } catch {
                        // fallback ke browser Photon/Nominatim
                    }

                    if (items.length === 0) {
                        try {
                            const photonUrl = `https://photon.komoot.io/api/?q=${encodeURIComponent(q)}&lat=${storeLat}&lon=${storeLng}&limit=6`;
                            const pRes = await fetch(photonUrl, { headers: { 'Accept': 'application/json' } });
                            if (pRes.ok) {
                                const pData = await pRes.json();
                                items = (pData?.features || []).map((f) => {
                                    const p = f.properties || {};
                                    const coords = f.geometry?.coordinates || [0, 0];
                                    const parts = [p.street, p.district, p.city || p.locality, p.state].filter(Boolean);
                                    return {
                                        title: p.name || p.street || 'Lokasi',
                                        description: parts.join(', ') || p.country || '',
                                        lat: parseFloat(coords[1]),
                                        lng: parseFloat(coords[0]),
                                    };
                                }).filter((i) => i.lat && i.lng);
                            }
                        } catch {
                            // lanjut Nominatim
                        }
                    }

                    if (items.length === 0) {
                        try {
                            const nomUrl = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=id&limit=6&viewbox=112.50,-7.50,112.90,-7.10&q=${encodeURIComponent(q)}`;
                            const nRes = await fetch(nomUrl, { headers: { 'Accept': 'application/json' } });
                            if (nRes.ok) {
                                const nData = await nRes.json();
                                if (Array.isArray(nData)) {
                                    items = nData.map((row) => ({
                                        title: (row.display_name || '').split(',')[0] || 'Lokasi',
                                        description: row.display_name || '',
                                        lat: parseFloat(row.lat),
                                        lng: parseFloat(row.lon),
                                    })).filter((i) => i.lat && i.lng);
                                }
                            }
                        } catch {
                            // ignore
                        }
                    }

                    renderSearchResults(items, q);
                };

                searchBtn?.addEventListener('click', searchLocations);
                searchInput?.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(searchDebounce);
                        searchLocations();
                    }
                });
                searchInput?.addEventListener('input', () => {
                    clearTimeout(searchDebounce);
                    const q = searchInput.value.trim();
                    if (q.length < 3) {
                        resultsBox?.classList.add('hidden');
                        return;
                    }
                    searchDebounce = setTimeout(searchLocations, 450);
                });

                document.addEventListener('click', (e) => {
                    if (resultsBox && !resultsBox.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
                        resultsBox.classList.add('hidden');
                    }
                });

                locateBtn?.addEventListener('click', () => {
                    if (!navigator.geolocation) {
                        window.showToast?.('warning', 'Browser tidak mendukung GPS lokasi otomatis.');
                        return;
                    }
                    navigator.geolocation.getCurrentPosition(
                        (pos) => applyCoordinate(pos.coords.latitude, pos.coords.longitude, { zoom: 16 }),
                        () => window.showToast?.('warning', 'Gagal mendapatkan lokasi saat ini. Pastikan GPS/Izin Lokasi aktif.')
                    );
                });

                window.handleGoogleMapsCheckoutFailure = () => {
                    const statusNote = document.getElementById('google-maps-status-note');
                    const mapContainer = document.getElementById('google-checkout-map');
                    if (statusNote) {
                        statusNote.textContent = 'Peta visual Google Maps sedang tidak tersedia, namun Anda tetap bisa mencari nama jalan/tempat di kotak pencarian di atas.';
                        statusNote.classList.remove('hidden');
                    }
                    if (mapContainer) mapContainer.classList.add('hidden');
                };
                window.gm_authFailure = window.handleGoogleMapsCheckoutFailure;

                window.initGoogleCheckoutMap = () => {
                    const mapContainer = document.getElementById('google-checkout-map');
                    if (!mapContainer || !window.google || !google.maps || !google.maps.Map) {
                        window.handleGoogleMapsCheckoutFailure();
                        return;
                    }

                    const initialLat = parseFloat(latInput?.value) || storeLat;
                    const initialLng = parseFloat(lngInput?.value) || storeLng;

                    try {
                        gMap = new google.maps.Map(mapContainer, {
                            center: { lat: initialLat, lng: initialLng },
                            zoom: 14,
                            disableDefaultUI: false,
                            zoomControl: true,
                        });

                        gMarker = new google.maps.Marker({
                            position: { lat: initialLat, lng: initialLng },
                            map: gMap,
                            draggable: true,
                            title: 'Geser ke lokasi Anda',
                        });

                        gMarker.addListener('dragend', (e) => {
                            applyCoordinate(e.latLng.lat(), e.latLng.lng(), { zoom: null });
                        });

                        gMap.addListener('click', (e) => {
                            applyCoordinate(e.latLng.lat(), e.latLng.lng(), { zoom: null });
                        });

                        window.updateGoogleMapMarker = (lat, lng) => {
                            applyCoordinate(lat, lng, { zoom: 15, skipReverse: true });
                        };

                        window.refreshGoogleCheckoutMap = () => {
                            google.maps.event.trigger(gMap, 'resize');
                            gMap.setCenter(gMarker.getPosition() || { lat: initialLat, lng: initialLng });
                        };
                    } catch {
                        window.handleGoogleMapsCheckoutFailure();
                    }
                };
            })();
        </script>
            <script src="https://maps.googleapis.com/maps/api/js?key={{ $googleMapsApiKey }}&callback=initGoogleCheckoutMap" async defer onerror="window.handleGoogleMapsCheckoutFailure()"></script>
        @endpush
    @endif
@endsection
