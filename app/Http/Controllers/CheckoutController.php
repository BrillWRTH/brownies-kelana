<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PickupLocation;
use App\Models\ShippingZone;
use App\Models\StoreSetting;
use App\Models\UserNotification;
use App\Notifications\OrderLifecycleNotification;
use App\Services\MidtransService;
use App\Services\OpenRouteService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout pemesanan pelanggan.
     */
    public function index(Request $request, OpenRouteService $ors): View|RedirectResponse
    {
        $user = $this->authenticatedUser();
        abort_unless($user !== null, 403);
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Akun admin tidak memiliki akses untuk checkout berbelanja.');
        }

        // 1. Ambil keranjang pengguna dan pastikan ada minimal 1 item terpilih yang masih tersedia
        $cart = Cart::query()
            ->with(['items.product.images', 'items.variant'])
            ->where('user_id', $user->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('products.index')
                ->with('error', 'Keranjang belanja kamu masih kosong. Pilih produk terlebih dahulu.');
        }

        $selectedItems = $cart->selectedItems();
        if ($selectedItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.');
        }

        foreach ($selectedItems as $cartItem) {
            if (! $cartItem->isAvailable()) {
                $productTitle = $cartItem->product?->name ?? 'Salah satu produk';

                return redirect()->route('cart.index')
                    ->with('error', $productTitle.' di keranjangmu sedang habis atau dinonaktifkan. Batalkan centang atau hapus produk tersebut sebelum checkout.');
            }
        }

        $selectedSubtotal = $cart->selectedSubtotalAmount();
        $unselectedCount = max(0, $cart->items->count() - $selectedItems->count());

        // 2. Muat pengaturan toko, lokasi pickup aktif, zona ongkir, dan kalender H-1
        $storeSetting = StoreSetting::current();
        $pickupLocations = PickupLocation::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $shippingZones = ShippingZone::query()
            ->where('is_active', true)
            ->orderBy('fee')
            ->get();
        $userAddresses = $user->addresses()->get();

        // 3. Susun data kalender untuk bulan berjalan dan bulan depan beserta kuota H-1
        $calendarDays = $this->buildCalendarDays($storeSetting);
        $defaultAvailableDay = collect($calendarDays)->firstWhere('available', true);
        $defaultLat = (float) ($user->saved_latitude ?? -7.3318500);
        $defaultLng = (float) ($user->saved_longitude ?? 112.7244100);

        $defaultRoute = $ors->getDrivingRoute(
            (float) $storeSetting->store_latitude,
            (float) $storeSetting->store_longitude,
            $defaultLat,
            $defaultLng
        );
        $defaultDistance = $defaultRoute['distance_km'];

        $initialShipping = $storeSetting->calculateShippingFee('delivery', $shippingZones->first()?->id, $defaultDistance);
        $initialShipping['duration_minutes'] = $defaultRoute['duration_minutes'];
        $initialShipping['source'] = $defaultRoute['source'];
        $googleMapsApiKey = (string) config('services.google_maps.api_key', '');

        return view('checkout.index', compact(
            'user',
            'cart',
            'selectedItems',
            'selectedSubtotal',
            'unselectedCount',
            'storeSetting',
            'pickupLocations',
            'shippingZones',
            'calendarDays',
            'defaultAvailableDay',
            'initialShipping',
            'userAddresses',
            'googleMapsApiKey'
        ));
    }

    /**
     * Menghitung estimasi ongkos kirim dan ketersediaan kuota tanggal via AJAX.
     */
    public function checkShipping(Request $request, OpenRouteService $ors): JsonResponse
    {
        // 1. Validasi parameter cek ongkir dan tanggal dari form checkout
        $validated = $request->validate([
            'delivery_type' => ['required', 'in:delivery,pickup'],
            'pickup_location_id' => ['nullable', 'integer'],
            'shipping_zone_id' => ['nullable', 'integer'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'distance_km' => ['nullable', 'numeric', 'min:0'],
            'scheduled_date' => ['nullable', 'date'],
        ]);

        $storeSetting = StoreSetting::current();
        $distanceKm = null;
        $durationMinutes = null;
        $routeSource = 'default';

        if ($validated['delivery_type'] === 'pickup') {
            $pickup = null;
            if (! empty($validated['pickup_location_id'])) {
                $pickup = PickupLocation::find($validated['pickup_location_id']);
            }
            $shipping = [
                'fee' => 0,
                'raw_fee' => 0,
                'base_fee' => 0,
                'additional_fee' => 0,
                'margin_fee' => 0,
                'method' => 'pickup',
                'service_name' => 'Ambil Sendiri (Pick-up)',
                'label' => 'Ambil sendiri (pick-up) · Gratis ongkir',
                'within_range' => true,
                'distance_km' => null,
                'duration_minutes' => null,
                'pickup_location' => $pickup ? [
                    'id' => $pickup->id,
                    'name' => $pickup->name,
                    'address' => $pickup->address,
                    'latitude' => (float) $pickup->latitude,
                    'longitude' => (float) $pickup->longitude,
                ] : null,
            ];
        } else {
            // Delivery
            $destLat = $validated['latitude'] ?? null;
            $destLng = $validated['longitude'] ?? null;

            // Jika koordinat belum terisi, coba ekstrak dari link Google Maps
            if (($destLat === null || $destLat === '' || $destLng === null || $destLng === '') && ! empty($validated['maps_url'])) {
                if (preg_match('/(?:@|q=|\?ll=)(-?\d+\.\d+),\s*(-?\d+\.\d+)/', $validated['maps_url'], $matches)) {
                    $destLat = (float) $matches[1];
                    $destLng = (float) $matches[2];
                }
            }

            if (
                $destLat !== null
                && $destLng !== null
                && $destLat !== ''
                && $destLng !== ''
            ) {
                $destLat = (float) $destLat;
                $destLng = (float) $destLng;
                $originLat = (float) $storeSetting->store_latitude;
                $originLng = (float) $storeSetting->store_longitude;

                $route = $ors->getDrivingRoute($originLat, $originLng, $destLat, $destLng);
                $distanceKm = $route['distance_km'];
                $durationMinutes = $route['duration_minutes'];
                $routeSource = $route['source'];
            } elseif (isset($validated['distance_km']) && $validated['distance_km'] !== '') {
                $distanceKm = (float) $validated['distance_km'];
            }

            $shipping = $storeSetting->calculateShippingFee(
                'delivery',
                $validated['shipping_zone_id'] ?? null,
                $distanceKm
            );

            $shipping['duration_minutes'] = $durationMinutes;
            $shipping['source'] = $routeSource;
        }

        $scheduleInfo = null;
        if (! empty($validated['scheduled_date'])) {
            $scheduleInfo = $storeSetting->checkScheduleDate($validated['scheduled_date']);
        }

        return response()->json([
            'shipping' => $shipping,
            'schedule' => $scheduleInfo,
        ]);
    }

    /**
     * Endpoint server-side geocoding pencarian tempat/alamat (aman tanpa ekspos API key).
     */
    public function geocode(Request $request, OpenRouteService $ors): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:255'],
        ]);

        $storeSetting = StoreSetting::current();
        $results = $ors->geocode(
            $validated['query'],
            (float) $storeSetting->store_latitude,
            (float) $storeSetting->store_longitude
        );

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * Endpoint server-side reverse geocoding dari koordinat GPS ke teks alamat.
     */
    public function reverseGeocode(Request $request, OpenRouteService $ors): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $data = $ors->reverseGeocode((float) $validated['latitude'], (float) $validated['longitude']);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Menyimpan alamat baru ke daftar buku alamat pelanggan.
     */
    public function saveAddress(Request $request): JsonResponse
    {
        $user = $this->authenticatedUser();
        abort_unless($user !== null, 403);
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_phone' => ['required', 'string', 'max:25'],
            'full_address' => ['required', 'string', 'max:1000'],
            'street' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'location_notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil disimpan.',
            'address' => $address,
        ]);
    }

    /**
     * Memvalidasi checkout, menghitung tarif otoritatif di server, membuat pesanan, dan meminta token Midtrans Snap asli.
     */
    public function store(Request $request, OpenRouteService $ors): RedirectResponse
    {
        $user = $this->authenticatedUser();
        abort_unless($user !== null, 403);
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Akun admin tidak memiliki akses untuk melakukan pemesanan belanja.');
        }

        $storeSetting = StoreSetting::current();

        // 1. Pastikan keranjang belanja memiliki minimal 1 item yang dipilih untuk checkout
        $cart = Cart::query()
            ->where('user_id', $user->id)
            ->withCount('items')
            ->first();

        if (! $cart || $cart->items_count === 0) {
            return redirect()->route('products.index')
                ->with('error', 'Keranjang belanja kamu kosong.');
        }

        if (! $cart->items()->where('is_selected', true)->exists()) {
            return redirect()->route('cart.index')
                ->with('error', 'Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.');
        }

        // 2. Validasi seluruh input pemesan, penerima/pengambil, jadwal, dan metode pembayaran QRIS
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^(?:\+?62|0)[8][1-9][0-9]{6,11}$/'],
            'customer_secondary_phone' => ['nullable', 'string', 'regex:/^(?:\+?62|0)[8][1-9][0-9]{6,11}$/'],
            'delivery_type' => ['required', 'in:delivery,pickup'],
            'pickup_location_id' => ['required_if:delivery_type,pickup', 'nullable', 'exists:pickup_locations,id'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'regex:/^(?:\+?62|0)[8][1-9][0-9]{6,11}$/'],
            'recipient_secondary_phone' => ['nullable', 'string', 'regex:/^(?:\+?62|0)[8][1-9][0-9]{6,11}$/'],
            'delivery_address' => ['required_if:delivery_type,delivery', 'nullable', 'string', 'max:1000'],
            'delivery_address_detail' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'string', 'max:1000'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'shipping_zone_id' => ['nullable', 'exists:shipping_zones,id'],
            'scheduled_date' => ['required', 'date'],
            'scheduled_time_slot' => ['required', 'string', 'max:50'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', 'in:qris,midtrans_snap'],
        ], [
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_phone.required' => 'Nomor telepon pemesan wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon pemesan harus berupa nomor HP Indonesia yang valid (contoh: 08123456789 atau +628123456789), minimal 10 digit.',
            'customer_secondary_phone.regex' => 'Nomor telepon pemesan cadangan harus berupa nomor HP Indonesia yang valid, minimal 10 digit.',
            'pickup_location_id.required_if' => 'Pilih lokasi pickup yang tersedia.',
            'recipient_name.required' => 'Nama penerima atau pengambil wajib diisi.',
            'recipient_phone.required' => 'Nomor telepon penerima/pengambil wajib diisi.',
            'recipient_phone.regex' => 'Nomor telepon penerima/pengambil harus berupa nomor HP Indonesia yang valid (contoh: 08123456789 atau +628123456789), minimal 10 digit.',
            'recipient_secondary_phone.regex' => 'Nomor telepon penerima cadangan harus berupa nomor HP Indonesia yang valid, minimal 10 digit.',
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi.',
            'delivery_latitude.between' => 'Koordinat lintang pengiriman tidak valid.',
            'delivery_longitude.between' => 'Koordinat bujur pengiriman tidak valid.',
            'scheduled_date.required' => 'Pilih tanggal pengiriman atau pengambilan.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran yang tersedia: QRIS atau Midtrans Snap (VA, e-Wallet, Transfer Bank).',
        ]);

        // 3. Periksa lokasi pickup aktif, zona ongkir aktif, serta slot waktu operasional
        $pickupLocation = null;
        if ($validated['delivery_type'] === 'pickup') {
            $pickupLocation = PickupLocation::query()
                ->where('is_active', true)
                ->find($validated['pickup_location_id'] ?? 0);

            if (! $pickupLocation) {
                return back()->withInput()->withErrors([
                    'pickup_location_id' => 'Lokasi pengambilan yang dipilih sudah tidak aktif.',
                ]);
            }
        }

        $selectedZoneId = null;
        if ($validated['delivery_type'] === 'delivery' && $storeSetting->shipping_method === 'zone') {
            if (! empty($validated['shipping_zone_id'])) {
                $zone = ShippingZone::query()
                    ->where('is_active', true)
                    ->find((int) $validated['shipping_zone_id']);

                if (! $zone) {
                    return back()->withInput()->withErrors([
                        'shipping_zone_id' => 'Zona pengiriman yang dipilih sudah tidak aktif.',
                    ]);
                }
                $selectedZoneId = $zone->id;
            } else {
                $defaultZone = ShippingZone::query()->where('is_active', true)->orderBy('fee')->first();
                if (! $defaultZone) {
                    return back()->withInput()->withErrors([
                        'shipping_zone_id' => 'Belum ada zona pengiriman aktif yang tersedia.',
                    ]);
                }
                $selectedZoneId = $defaultZone->id;
            }
        }

        $allowedSlots = $storeSetting->delivery_slots ?? ['09.00-11.00 WIB', '13.00-15.00 WIB'];
        if (! in_array($validated['scheduled_time_slot'], $allowedSlots, true)) {
            return back()->withInput()->withErrors([
                'scheduled_time_slot' => 'Slot waktu pengiriman/pengambilan yang dipilih tidak tersedia.',
            ]);
        }

        // 5. Hitung jarak otoritatif rute jalan di backend menggunakan OpenRouteService
        $distanceKm = null;
        $durationMinutes = null;
        $routeSource = 'default';

        if ($validated['delivery_type'] === 'delivery') {
            if ($storeSetting->shipping_method === 'distance' || $storeSetting->shipping_method === 'internal_estimator') {
                $destLat = $validated['delivery_latitude'] ?? null;
                $destLng = $validated['delivery_longitude'] ?? null;

                // Jika koordinat belum terisi, coba ekstrak dari link Google Maps jika ada
                if (($destLat === null || $destLat === '' || $destLng === null || $destLng === '') && ! empty($validated['maps_url'])) {
                    if (preg_match('/(?:@|q=|\?ll=)(-?\d+\.\d+),\s*(-?\d+\.\d+)/', $validated['maps_url'], $matches)) {
                        $destLat = (float) $matches[1];
                        $destLng = (float) $matches[2];
                    }
                }

                if (
                    $destLat !== null
                    && $destLng !== null
                    && $destLat !== ''
                    && $destLng !== ''
                ) {
                    $originLat = (float) $storeSetting->store_latitude;
                    $originLng = (float) $storeSetting->store_longitude;

                    $route = $ors->getDrivingRoute($originLat, $originLng, (float) $destLat, (float) $destLng);
                    $distanceKm = $route['distance_km'];
                    $durationMinutes = $route['duration_minutes'];
                    $routeSource = $route['source'];
                }
            }
        }

        $shipping = $storeSetting->calculateShippingFee(
            $validated['delivery_type'],
            $selectedZoneId,
            $distanceKm
        );

        if (! $shipping['within_range']) {
            return back()->withInput()->withErrors([
                'delivery_address' => $shipping['label'].'. Silakan pilih metode Pickup atau alamat lain.',
            ]);
        }

        $quotationSnapshot = [
            'method' => $shipping['method'],
            'service_name' => $shipping['service_name'] ?? 'Kurir Kelana / GoSend',
            'fee' => (int) $shipping['fee'],
            'raw_fee' => $shipping['raw_fee'] ?? (int) $shipping['fee'],
            'base_fee' => $shipping['base_fee'] ?? 0,
            'additional_fee' => $shipping['additional_fee'] ?? 0,
            'margin_fee' => $shipping['margin_fee'] ?? 0,
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'route_source' => $routeSource,
            'breakdown' => $shipping['breakdown'] ?? null,
            'calculated_at' => now()->toIso8601String(),
        ];

        $mapsUrl = null;
        if ($validated['delivery_type'] === 'pickup' && $pickupLocation) {
            $mapsUrl = $pickupLocation->maps_url;
        } elseif (! empty($validated['maps_url'])) {
            $mapsUrl = trim($validated['maps_url']);
        } elseif (! empty($validated['delivery_latitude']) && ! empty($validated['delivery_longitude'])) {
            $mapsUrl = 'https://maps.google.com/?q='.$validated['delivery_latitude'].','.$validated['delivery_longitude'];
        } elseif (! empty($validated['delivery_address'])) {
            $mapsUrl = 'https://maps.google.com/?q='.urlencode($validated['delivery_address']);
        }

        // 6. Simpan pesanan, rincian item, log awal, data pembayaran QRIS, dan kosongkan keranjang secara atomik
        try {
            $order = DB::transaction(function () use (
                $user,
                $validated,
                $storeSetting,
                $shipping,
                $selectedZoneId,
                $mapsUrl,
                $quotationSnapshot
            ): Order {
                $lockedCart = Cart::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedCart) {
                    throw new RuntimeException('CART_EMPTY');
                }

                $selectedCartItems = $lockedCart->items()
                    ->with(['product', 'variant'])
                    ->where('is_selected', true)
                    ->orderBy('id')
                    ->get();

                if ($selectedCartItems->isEmpty()) {
                    throw new RuntimeException($lockedCart->items()->exists() ? 'NO_SELECTED_ITEMS' : 'CART_EMPTY');
                }

                // Periksa ulang ketersediaan setiap item terpilih & variannya secara langsung dari database
                $subtotal = 0;
                $itemDetails = [];
                foreach ($selectedCartItems as $cartItem) {
                    $product = $cartItem->product;
                    $variant = $cartItem->variant;

                    if (
                        ! $product
                        || ! $product->is_active
                        || ! $product->is_available
                        || ($cartItem->product_variant_id && (! $variant || $variant->product_id !== $product->id || ! $variant->is_available))
                    ) {
                        $itemLabel = $product?->name ?? 'Produk';
                        throw new RuntimeException('UNAVAILABLE_ITEM:'.$itemLabel);
                    }

                    $unitPrice = $cartItem->unitPrice();
                    $lineTotal = $unitPrice * (int) $cartItem->quantity;
                    $subtotal += $lineTotal;

                    $itemDetails[] = [
                        'id' => $variant ? 'PRD-'.$product->id.'-V'.$variant->id : 'PRD-'.$product->id,
                        'price' => $unitPrice,
                        'quantity' => (int) $cartItem->quantity,
                        'name' => mb_substr($product->name.($variant ? ' - '.$variant->name : ''), 0, 50),
                    ];
                }

                // Periksa kembali aturan H-1 dan kuota harian di dalam transaksi agar bebas kondisi balapan
                $scheduleCheck = $storeSetting->checkScheduleDate($validated['scheduled_date']);
                if (! $scheduleCheck['available']) {
                    throw new RuntimeException('SCHEDULE_INVALID:'.$scheduleCheck['reason']);
                }

                if ($shipping['fee'] > 0) {
                    $itemDetails[] = [
                        'id' => 'SHIPPING',
                        'price' => (int) $shipping['fee'],
                        'quantity' => 1,
                        'name' => mb_substr($shipping['label'], 0, 50),
                    ];
                }

                $totalAmount = $subtotal + (int) $shipping['fee'];
                $orderNumber = Order::generateOrderNumber();
                $deadline = now()->addMinutes((int) $storeSetting->payment_timeout_minutes);
                $customerEmail = trim((string) ($validated['customer_email'] ?: $user->email));

                $createdOrder = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $user->id,
                    'source' => 'website',
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $customerEmail,
                    'customer_phone' => $validated['customer_phone'],
                    'customer_secondary_phone' => $validated['customer_secondary_phone'] ?? null,
                    'delivery_type' => $validated['delivery_type'],
                    'pickup_location_id' => $validated['delivery_type'] === 'pickup' ? $validated['pickup_location_id'] : null,
                    'recipient_name' => $validated['recipient_name'],
                    'recipient_phone' => $validated['recipient_phone'],
                    'recipient_secondary_phone' => $validated['recipient_secondary_phone'] ?? null,
                    'delivery_address' => $validated['delivery_type'] === 'delivery' ? $validated['delivery_address'] : null,
                    'delivery_address_detail' => $validated['delivery_type'] === 'delivery' ? ($validated['delivery_address_detail'] ?? null) : null,
                    'delivery_latitude' => $validated['delivery_latitude'] ?? null,
                    'delivery_longitude' => $validated['delivery_longitude'] ?? null,
                    'delivery_distance_km' => $shipping['distance_km'],
                    'shipping_zone_id' => $validated['delivery_type'] === 'delivery' && $shipping['method'] === 'zone' ? $selectedZoneId : null,
                    'shipping_method_snapshot' => $shipping['method'],
                    'shipping_quotation_snapshot' => $quotationSnapshot,
                    'maps_url' => $mapsUrl,
                    'scheduled_date' => $validated['scheduled_date'],
                    'scheduled_time_slot' => $validated['scheduled_time_slot'],
                    'subtotal' => $subtotal,
                    'shipping_fee' => (int) $shipping['fee'],
                    'total_amount' => $totalAmount,
                    'customer_note' => trim((string) ($validated['customer_note'] ?? $lockedCart->order_note ?? '')) ?: null,
                    'order_status' => 'menunggu_pembayaran',
                    'payment_status' => 'belum_dibayar',
                    'payment_deadline_at' => $deadline,
                ]);

                foreach ($selectedCartItems as $cartItem) {
                    $unitPrice = $cartItem->unitPrice();
                    OrderItem::create([
                        'order_id' => $createdOrder->id,
                        'product_id' => $cartItem->product_id,
                        'product_variant_id' => $cartItem->product_variant_id,
                        'product_name' => $cartItem->product->name,
                        'variant_name' => $cartItem->variant?->name,
                        'unit_price' => $unitPrice,
                        'quantity' => $cartItem->quantity,
                        'subtotal' => $unitPrice * $cartItem->quantity,
                        'custom_note' => $cartItem->custom_note,
                    ]);
                }

                $createdOrder->logs()->create([
                    'user_id' => $user->id,
                    'actor_name' => $user->name,
                    'event_type' => 'created',
                    'title' => 'Pesanan Dibuat',
                    'description' => 'Pesanan dibuat melalui checkout website. Batas pembayaran '.(int) $storeSetting->payment_timeout_minutes.' menit.',
                ]);

                // 7. Buat catatan pembayaran sesuai metode (Midtrans Snap / QRIS Manual)
                $isMidtrans = $validated['payment_method'] === 'midtrans_snap';
                $gateway = $isMidtrans ? 'midtrans_snap' : 'qris_manual';
                $paymentMethod = $isMidtrans ? 'midtrans_snap' : 'qris';
                $channelLabel = $isMidtrans ? 'Midtrans Snap' : 'QRIS Brownies Kelana';

                Payment::create([
                    'order_id' => $createdOrder->id,
                    'gateway' => $gateway,
                    'payment_method' => $paymentMethod,
                    'channel_label' => $channelLabel,
                    'qris_url' => $isMidtrans ? null : 'images/kelana/qris-brownies-kelana.jpg',
                    'amount' => $totalAmount,
                    'status' => 'pending',
                    'expires_at' => $deadline,
                ]);

                // 8. Kirim notifikasi ke dashboard pelanggan & inbox admin
                $paymentDesc = $isMidtrans
                    ? 'via Midtrans (Transfer Bank, VA, e-Wallet, Minimarket, QRIS)'
                    : 'via QRIS Manual (unggah bukti, verifikasi admin)';

                UserNotification::create([
                    'user_id' => $user->id,
                    'order_id' => $createdOrder->id,
                    'audience' => 'customer',
                    'category' => 'pesanan',
                    'channel' => 'dashboard',
                    'title' => 'Menunggu Pembayaran '.$channelLabel,
                    'message' => 'Pesanan '.$orderNumber.' berhasil dibuat. Silakan lanjutkan pembayaran '.$paymentDesc.' dalam '.(int) $storeSetting->payment_timeout_minutes.' menit.',
                    'delivery_status' => 'terkirim',
                    'action_url' => route('payments.show', $createdOrder),
                ]);

                UserNotification::create([
                    'user_id' => null,
                    'order_id' => $createdOrder->id,
                    'audience' => 'admin',
                    'category' => 'pesanan',
                    'channel' => 'dashboard',
                    'title' => 'Pesanan Baru Masuk',
                    'message' => $orderNumber.' · '.$createdOrder->customer_name.' · Rp '.number_format($totalAmount, 0, ',', '.').' via Checkout Website ('.$channelLabel.').',
                    'delivery_status' => 'terkirim',
                    'action_url' => route('admin.orders.show', $createdOrder),
                ]);

                // 9. Hapus hanya item yang dipilih untuk checkout; produk yang tidak dipilih tetap di keranjang
                $lockedCart->items()->where('is_selected', true)->delete();
                $lockedCart->update(['order_note' => null]);

                return $createdOrder;
            });
        } catch (RuntimeException $exception) {
            $msg = $exception->getMessage();

            if ($msg === 'CART_EMPTY') {
                return redirect()->route('products.index')
                    ->with('error', 'Keranjang belanja kamu kosong.');
            }

            if ($msg === 'NO_SELECTED_ITEMS') {
                return redirect()->route('cart.index')
                    ->with('error', 'Pilih minimal 1 produk di keranjang untuk melanjutkan checkout.');
            }

            if (str_starts_with($msg, 'UNAVAILABLE_ITEM:')) {
                $itemName = substr($msg, strlen('UNAVAILABLE_ITEM:'));

                return redirect()->route('cart.index')
                    ->with('error', $itemName.' atau variannya sedang habis/nonaktif. Perbarui keranjang sebelum checkout.');
            }

            if (str_starts_with($msg, 'SCHEDULE_INVALID:')) {
                return back()->withInput()->withErrors([
                    'scheduled_date' => substr($msg, strlen('SCHEDULE_INVALID:')),
                ]);
            }

            throw $exception;
        }

        // 9. Buat Snap token Midtrans setelah transaksi DB commit (order & payment sudah tersimpan)
        $isMidtrans = $validated['payment_method'] === 'midtrans_snap';
        $channelLabel = $isMidtrans ? 'Midtrans Snap' : 'QRIS Manual';

        if ($isMidtrans) {
            try {
                $midtransService = app(MidtransService::class);
                $midtransService->createSnapTransaction($order);
            } catch (Throwable $exception) {
                Log::warning('Gagal membuat Snap token Midtrans untuk pesanan '.$order->order_number.' (order tetap disimpan): '.$exception->getMessage());
            }
        }

        // 10. Perbarui data alamat tersimpan profil jika belum ada atau diminta
        if ($user && $order->delivery_type === 'delivery' && ! empty($order->delivery_address)) {
            if (empty($user->saved_address) || $request->boolean('save_to_profile')) {
                $user->update([
                    'saved_address' => $order->delivery_address,
                    'saved_address_detail' => $order->delivery_address_detail,
                    'saved_maps_url' => $order->maps_url,
                    'saved_latitude' => $order->delivery_latitude,
                    'saved_longitude' => $order->delivery_longitude,
                ]);
            }
        }

        // 11. Kirim email konfirmasi pesanan dibuat tanpa mengganggu redirect checkout
        if (! empty($order->customer_email)) {
            try {
                $emailTitle = 'Pesanan '.$order->order_number.' Menunggu Pembayaran '.$channelLabel.' — Brownies Kelana';
                $emailBody = 'Pesanan Anda berhasil dibuat dan menunggu pembayaran melalui '.$channelLabel.($isMidtrans ? ' (Transfer Bank, VA, e-Wallet, Minimarket, QRIS)' : ' (unggah bukti, verifikasi admin)').'.';
                $emailAction = $isMidtrans ? 'Bayar via Midtrans Sekarang' : 'Lanjutkan ke Halaman Pembayaran';

                Notification::route('mail', $order->customer_email)->notify(
                    new OrderLifecycleNotification(
                        $order,
                        $emailTitle,
                        $emailBody,
                        'Silakan lanjutkan pembayaran di halaman pembayaran dalam '.(int) $storeSetting->payment_timeout_minutes.' menit sebelum pesanan kedaluwarsa otomatis.',
                        $emailAction,
                        route('payments.show', $order)
                    )
                );
            } catch (Throwable $exception) {
                Log::warning('Gagal mengirim email konfirmasi checkout '.$order->order_number.': '.$exception->getMessage());
            }
        }

        return redirect()->route('payments.show', $order)
            ->with('success', 'Pesanan '.$order->order_number.' berhasil dibuat! Silakan lanjutkan pembayaran via '.$channelLabel.'.');
    }

    /**
     * Menyusun daftar tanggal 35 hari ke depan beserta status ketersediaan dan sisa kuota.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildCalendarDays(StoreSetting $storeSetting): array
    {
        $days = [];
        $today = Carbon::today();
        for ($offset = 0; $offset < 35; $offset++) {
            $date = $today->copy()->addDays($offset);
            $check = $storeSetting->checkScheduleDate($date->toDateString());
            $days[] = [
                'date' => $date->toDateString(),
                'day_number' => $date->day,
                'day_short' => $date->locale('id')->isoFormat('ddd'),
                'month_label' => $date->locale('id')->isoFormat('MMMM YYYY'),
                'is_today' => $offset === 0,
                'available' => $check['available'],
                'status' => $check['status'],
                'used_quota' => $check['used_quota'],
                'remaining_quota' => $check['remaining_quota'],
                'reason' => $check['reason'],
            ];
        }

        return $days;
    }
}
