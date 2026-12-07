<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Holiday;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\StoreSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CartAndCheckoutShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memastikan pelanggan dapat menambah, mengubah jumlah, menulis catatan, dan menghapus item keranjang, serta produk habis ditolak.
     */
    public function test_cart_crud_operations_and_sold_out_rejection(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $fudgy = Product::query()->where('slug', 'brownies-original')->with('variants')->firstOrFail();
        $soldOut = Product::query()->where('slug', 'matcha-burnt-cheesecake')->with('variants')->firstOrFail();

        $this->actingAs($customer);

        // Produk stok habis ditolak saat masuk keranjang
        $this->post(route('cart.items.store'), [
            'product_id' => $soldOut->id,
            'quantity' => 1,
        ])->assertRedirect()
            ->assertSessionHas('error');

        // Produk tersedia berhasil masuk keranjang dengan custom note tanpa memaksa buka panel keranjang
        $this->post(route('cart.items.store'), [
            'product_id' => $fudgy->id,
            'product_variant_id' => $fudgy->variants->first()->id,
            'quantity' => 2,
            'custom_note' => 'Happy Birthday!',
        ])->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionMissing('open_cart_drawer');

        $cart = Cart::query()->where('user_id', $customer->id)->with('items')->firstOrFail();
        $item = $cart->items->firstOrFail();
        $this->assertSame(2, $item->quantity);
        $this->assertSame('Happy Birthday!', $item->custom_note);

        // Perbarui kuantitas item
        $this->patch(route('cart.items.update', $item), ['quantity' => 4])
            ->assertRedirect();
        $this->assertSame(4, $item->fresh()->quantity);

        // Simpan catatan keseluruhan keranjang
        $this->patch(route('cart.note.update'), ['order_note' => 'Kirim sore ya kak'])
            ->assertRedirect();
        $this->assertSame('Kirim sore ya kak', $cart->fresh()->order_note);

        // Hapus item dari keranjang
        $this->delete(route('cart.items.destroy', $item))
            ->assertRedirect();
        $this->assertCount(0, $cart->fresh()->items);
    }

    /**
     * Memastikan aturan H-1 menolak tanggal hari ini, hari tutup, hari libur, dan kuota penuh.
     */
    public function test_checkout_validates_h1_closed_days_holidays_and_daily_quota(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $fudgy = Product::query()->where('slug', 'brownies-original')->with('variants')->firstOrFail();
        $pickup = PickupLocation::query()->where('is_active', true)->firstOrFail();
        $storeSetting = StoreSetting::current();

        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $fudgy->id,
            'product_variant_id' => $fudgy->variants->first()->id,
            'quantity' => 1,
        ]);

        $basePayload = [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'pickup_location_id' => $pickup->id,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ];

        // 1. Tolak hari ini (melanggar aturan H-1)
        $this->post(route('checkout.store'), array_merge($basePayload, [
            'scheduled_date' => Carbon::today()->toDateString(),
        ]))->assertSessionHasErrors('scheduled_date');

        // 2. Cari hari Rabu berikutnya yang disetel tutup di operasional toko
        $nextWednesday = Carbon::today()->addDays(2);
        while ($nextWednesday->dayOfWeek !== Carbon::WEDNESDAY) {
            $nextWednesday->addDay();
        }
        $this->post(route('checkout.store'), array_merge($basePayload, [
            'scheduled_date' => $nextWednesday->toDateString(),
        ]))->assertSessionHasErrors('scheduled_date');

        // 3. Tolak tanggal hari libur terdaftar
        $holidayDate = Holiday::query()->where('is_active', true)->firstOrFail()->holiday_date->toDateString();
        $this->post(route('checkout.store'), array_merge($basePayload, [
            'scheduled_date' => $holidayDate,
        ]))->assertSessionHasErrors('scheduled_date');

        // 4. Cari tanggal terbuka valid lalu penuhkan kuota menjadi 1 untuk menguji pembatasan kuota penuh
        $openDate = $this->findFirstAvailableDate($storeSetting);
        $storeSetting->update(['daily_quota' => 1]);
        Order::create([
            'order_number' => 'BC-9001',
            'user_id' => $customer->id,
            'source' => 'website',
            'customer_name' => 'Test',
            'customer_phone' => '0812',
            'delivery_type' => 'pickup',
            'pickup_location_id' => $pickup->id,
            'recipient_name' => 'Test',
            'recipient_phone' => '0812',
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'subtotal' => 50000,
            'shipping_fee' => 0,
            'total_amount' => 50000,
            'order_status' => 'diproses',
            'payment_status' => 'lunas',
        ]);

        $this->post(route('checkout.store'), array_merge($basePayload, [
            'scheduled_date' => $openDate,
        ]))->assertSessionHasErrors('scheduled_date');
    }

    /**
     * Memastikan perhitungan ongkir mode Pickup, Flat, Zona, dan Jarak (termasuk batas max km) bekerja akurat.
     */
    public function test_shipping_modes_flat_zone_distance_and_pickup_calculate_correctly(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $storeSetting = StoreSetting::current();
        $zone = ShippingZone::query()->where('is_active', true)->orderByDesc('fee')->firstOrFail();

        $this->actingAs($customer);

        // Mode Pickup selalu Rp 0
        $this->postJson(route('checkout.check-shipping'), [
            'delivery_type' => 'pickup',
        ])->assertOk()
            ->assertJsonPath('shipping.fee', 0)
            ->assertJsonPath('shipping.method', 'pickup');

        // Mode Flat
        $storeSetting->update(['shipping_method' => 'flat', 'flat_shipping_fee' => 15000]);
        $this->postJson(route('checkout.check-shipping'), [
            'delivery_type' => 'delivery',
        ])->assertOk()
            ->assertJsonPath('shipping.fee', 15000)
            ->assertJsonPath('shipping.method', 'flat');

        // Mode Zona
        $storeSetting->update(['shipping_method' => 'zone']);
        $this->postJson(route('checkout.check-shipping'), [
            'delivery_type' => 'delivery',
            'shipping_zone_id' => $zone->id,
        ])->assertOk()
            ->assertJsonPath('shipping.fee', $zone->fee)
            ->assertJsonPath('shipping.method', 'zone');

        // Mode Jarak: base 3 km = Rp 10.000, +Rp 2.500/km maks 25 km
        // Jarak 5.2 km => kelebihan ceil(5.2 - 3) = 3 km => 10.000 + (3 * 2.500) = 17.500
        $storeSetting->update([
            'shipping_method' => 'distance',
            'distance_base_km' => 3.0,
            'distance_base_fee' => 10000,
            'distance_per_km_fee' => 2500,
            'distance_max_km' => 25.0,
        ]);

        $this->postJson(route('checkout.check-shipping'), [
            'delivery_type' => 'delivery',
            'distance_km' => 5.2,
        ])->assertOk()
            ->assertJsonPath('shipping.fee', 17500)
            ->assertJsonPath('shipping.within_range', true);

        // Jarak melebihi 25 km => ditolak / within_range false
        $this->postJson(route('checkout.check-shipping'), [
            'delivery_type' => 'delivery',
            'distance_km' => 30.5,
        ])->assertOk()
            ->assertJsonPath('shipping.within_range', false);
    }

    /**
     * Memastikan server mengabaikan manipulasi jarak frontend, menolak varian habis, dan menolak zona/pickup nonaktif.
     */
    public function test_checkout_ignores_tampered_distance_and_rejects_unavailable_variants_or_inactive_shipping(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY');
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-security-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-security-test',
            ], 201),
        ]);

        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $product = Product::query()->where('slug', 'brownies-original')->with('variants')->firstOrFail();
        $variant = $product->variants->first();
        $storeSetting = StoreSetting::current();
        $openDate = $this->findFirstAvailableDate($storeSetting);

        $this->actingAs($customer);

        // 1. Varian yang tidak tersedia ditolak masuk keranjang
        $variant->update(['is_available' => false]);
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect()
            ->assertSessionHas('error');

        $variant->update(['is_available' => true]);
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        // 2. Mode ongkir jarak: kirim koordinat jauh (Malang ~80 km) dengan manipulasi delivery_distance_km = 0.5 => wajib ditolak!
        $storeSetting->update([
            'shipping_method' => 'distance',
            'distance_base_km' => 3.0,
            'distance_base_fee' => 10000,
            'distance_per_km_fee' => 2500,
            'distance_max_km' => 25.0,
        ]);

        $this->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'delivery',
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Alun-alun Malang',
            'delivery_latitude' => -7.9826,
            'delivery_longitude' => 112.6308,
            'delivery_distance_km' => 0.5,
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ])->assertSessionHasErrors('delivery_address');

        // 3. Pickup nonaktif ditolak
        $pickup = PickupLocation::query()->where('is_active', true)->firstOrFail();
        $pickup->update(['is_active' => false]);

        $this->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'pickup_location_id' => $pickup->id,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ])->assertSessionHasErrors('pickup_location_id');
    }

    /**
     * Memastikan pelanggan dapat memilih item tertentu di keranjang untuk di-checkout dan item yang tidak dipilih tetap tersimpan di keranjang.
     */
    public function test_selective_cart_checkout_leaves_unselected_items_in_cart(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $products = Product::query()
            ->with('variants')
            ->where('is_active', true)
            ->where('is_available', true)
            ->take(2)
            ->get();
        $this->assertCount(2, $products);

        $firstProduct = $products[0];
        $secondProduct = $products[1];
        $firstVariant = $firstProduct->variants->first();
        $secondVariant = $secondProduct->variants->first();

        $pickup = PickupLocation::query()->where('is_active', true)->firstOrFail();
        $storeSetting = StoreSetting::current();
        $openDate = $this->findFirstAvailableDate($storeSetting);

        $this->actingAs($customer);

        // 1. Tambahkan 2 produk ke keranjang (keduanya otomatis terpilih / is_selected = true)
        $this->post(route('cart.items.store'), [
            'product_id' => $firstProduct->id,
            'product_variant_id' => $firstVariant?->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('cart.items.store'), [
            'product_id' => $secondProduct->id,
            'product_variant_id' => $secondVariant?->id,
            'quantity' => 1,
        ])->assertRedirect();

        $cart = Cart::query()->where('user_id', $customer->id)->with('items')->firstOrFail();
        $this->assertCount(2, $cart->items);

        $firstItem = $cart->items->firstWhere('product_id', $firstProduct->id);
        $secondItem = $cart->items->firstWhere('product_id', $secondProduct->id);
        $this->assertTrue($firstItem->is_selected);
        $this->assertTrue($secondItem->is_selected);

        // 2. Batalkan centang item kedua via AJAX JSON -> hanya item pertama yang terhitung di subtotal terpilih
        $this->patchJson(route('cart.items.toggle-select', $secondItem), ['is_selected' => false])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('selected_items_count', 1)
            ->assertJsonPath('unselected_items_count', 1)
            ->assertJsonPath('selected_quantity', 2)
            ->assertJsonPath('selected_subtotal', $firstItem->lineSubtotal());

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Pilih Semua')
            ->assertSee('1 produk tidak dicentang');

        // 3. Tandai item kedua tidak tersedia: tetap TIDAK memblokir checkout karena tidak dicentang!
        $secondProduct->update(['is_available' => false]);

        // 4. Mencoba memilih item yang stoknya habis wajib ditolak
        $this->patchJson(route('cart.items.toggle-select', $secondItem), ['is_selected' => true])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 5. Batalkan semua pilihan terlebih dahulu -> akses halaman & submit checkout harus ditolak dan diarahkan ke keranjang
        $this->patchJson(route('cart.items.select-all'), ['is_selected' => false])
            ->assertOk()
            ->assertJsonPath('selected_items_count', 0);

        $this->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        $this->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'pickup_location_id' => $pickup->id,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ])->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');

        // 6. Klik "Pilih Semua" -> hanya item pertama (yang tersedia) yang terpilih; item kedua yang habis tetap dilewati
        $this->patchJson(route('cart.items.select-all'), ['is_selected' => true])
            ->assertOk()
            ->assertJsonPath('selected_items_count', 1)
            ->assertJsonPath('skipped_unavailable', 1);

        $checkoutResponse = $this->get(route('checkout.index'))
            ->assertOk();
        $checkoutMainHtml = explode('id="kelana-cart-drawer"', $checkoutResponse->getContent())[0];
        $this->assertStringContainsString('data-checkout-breadcrumbs', $checkoutMainHtml);
        $this->assertStringContainsString('Pemesan &amp; Pengiriman', $checkoutMainHtml);
        $this->assertStringContainsString('Jadwal &amp; Pembayaran', $checkoutMainHtml);
        $this->assertStringContainsString($firstProduct->name, $checkoutMainHtml);
        $this->assertStringNotContainsString($secondProduct->name, $checkoutMainHtml);
        $this->assertStringContainsString('tetap tersimpan aman di keranjangmu', $checkoutMainHtml);

        // 8. Submit checkout -> pesanan hanya berisi item pertama, dan item kedua TETAP berada di keranjang
        $this->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'pickup_location_id' => $pickup->id,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->with('items')->firstOrFail();
        $this->assertCount(1, $order->items);
        $this->assertSame($firstProduct->id, $order->items->first()->product_id);
        $this->assertSame($firstItem->lineSubtotal(), (int) $order->subtotal);

        $remainingItems = $cart->fresh()->items;
        $this->assertCount(1, $remainingItems);
        $this->assertSame($secondProduct->id, $remainingItems->first()->product_id);
        $this->assertFalse($remainingItems->first()->is_selected);

        // 9. Kembalikan stok item kedua, lalu uji aksi "Beli Sekarang" pada item pertama -> hanya item pertama yang terpilih untuk checkout
        $secondProduct->update(['is_available' => true]);
        $remainingItems->first()->update(['is_selected' => true]);

        $this->post(route('cart.items.store'), [
            'product_id' => $firstProduct->id,
            'product_variant_id' => $firstVariant?->id,
            'quantity' => 1,
            'buy_now' => 1,
        ])->assertRedirect(route('checkout.index'));

        $cartAfterBuyNow = $cart->fresh()->load('items');
        $this->assertCount(2, $cartAfterBuyNow->items);
        $this->assertFalse($cartAfterBuyNow->items->firstWhere('product_id', $secondProduct->id)->is_selected);
        $this->assertTrue($cartAfterBuyNow->items->firstWhere('product_id', $firstProduct->id)->is_selected);

        // 10. Hapus hanya item terpilih -> item kedua (yang tidak dicentang) tetap ada di keranjang
        $this->deleteJson(route('cart.items.destroy-selected'))
            ->assertOk()
            ->assertJsonPath('deleted_count', 1)
            ->assertJsonPath('total_items_count', 1);

        $this->assertCount(1, $cart->fresh()->items);
        $this->assertSame($secondProduct->id, $cart->fresh()->items->first()->product_id);
    }

    /**
     * Memastikan aksi notifikasi, keranjang, dan toggle admin mendukung respons JSON AJAX tanpa reload halaman.
     */
    public function test_in_page_actions_return_ajax_json_without_page_reload(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $product = Product::query()->with('variants')->where('is_active', true)->where('is_available', true)->firstOrFail();

        // 1. Notifikasi pelanggan "Tandai semua dibaca" mengembalikan JSON dengan unread_count = 0
        $this->actingAs($customer)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 0);

        // 2. Tambah, update qty, simpan catatan, & hapus keranjang via AJAX JSON menyertakan drawer_html
        $this->actingAs($customer)
            ->postJson(route('cart.items.store'), [
                'product_id' => $product->id,
                'product_variant_id' => $product->variants->first()?->id,
                'quantity' => 1,
                'include_cart_page' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('open_drawer', false)
            ->assertJsonStructure(['success', 'message', 'total_quantity', 'drawer_html', 'cart_page_html']);

        $cart = Cart::query()->where('user_id', $customer->id)->with('items')->firstOrFail();
        $item = $cart->items->firstOrFail();

        $this->patchJson(route('cart.items.update', $item), ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_quantity', 3);

        $this->patchJson(route('cart.note.update'), ['order_note' => 'Tanpa reload test'])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSame('Tanpa reload test', $cart->fresh()->order_note);

        $this->deleteJson(route('cart.items.destroy', $item))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_quantity', 0);

        // 3. Aksi Admin inbox read-all & toggle status produk mengembalikan JSON
        $wasAvailable = (bool) $product->is_available;
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($admin)
            ->postJson(route('admin.products.toggle-status', $product), ['field' => 'is_available'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_available', ! $wasAvailable);
    }

    public function test_checkout_has_two_steps_location_search_and_preserves_error_mapping(): void
    {
        Config::set('services.google_maps.api_key', 'checkout-test-key');
        Config::set('services.openrouteservice.api_key', '');
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $product = Product::query()->where('slug', 'brownies-original')->firstOrFail();
        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect();

        $response = $this->get(route('checkout.index'))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(2, $xpath->query('//*[@data-checkout-tab]')->length);
        foreach ([
            'customer_name' => 'buyer', 'customer_email' => 'buyer', 'customer_phone' => 'buyer',
            'customer_secondary_phone' => 'buyer', 'recipient_name' => 'buyer',
            'recipient_phone' => 'buyer', 'recipient_secondary_phone' => 'buyer',
            'delivery_type' => 'buyer', 'delivery_address' => 'buyer',
            'delivery_address_detail' => 'buyer', 'maps_url' => 'buyer',
            'delivery_latitude' => 'buyer', 'delivery_longitude' => 'buyer',
            'pickup_location_id' => 'buyer', 'shipping_zone_id' => 'buyer',
            'scheduled_date' => 'schedule', 'scheduled_time_slot' => 'schedule',
            'customer_note' => 'schedule', 'payment_method' => 'schedule',
        ] as $field => $step) {
            $this->flushSession();
            $errors = (new ViewErrorBag)->put('default', new MessageBag([$field => 'Periksa isian ini.']));
            $this->withSession([
                'errors' => $errors,
                '_old_input' => ['delivery_address' => 'Alamat manual tetap tersimpan'],
            ]);
            $this->app['session']->save();
            $response = $this->get(route('checkout.index'))->assertOk();
            $response->assertSee('data-default-tab="'.$step.'"', false)
                ->assertSee('Alamat manual tetap tersimpan');
        }

        $this->assertSame(1, $xpath->query('//input[@id="checkout-location-search" and @type="text"]')->length);
        $this->assertSame(1, $xpath->query('//textarea[@name="delivery_address"]')->length);
        $this->assertSame('buyer', $xpath->query('//*[@name="delivery_address"]/ancestor::*[@data-checkout-panel][1]')->item(0)->getAttribute('data-checkout-panel'));
        $this->assertSame('schedule', $xpath->query('//*[@name="payment_method"]/ancestor::*[@data-checkout-panel][1]')->item(0)->getAttribute('data-checkout-panel'));

        Config::set('services.google_maps.api_key', '');
        $this->get(route('checkout.index'))->assertOk()
            ->assertSee('name="delivery_address"', false)
            ->assertSee('name="maps_url"', false)
            ->assertDontSee('id="checkout-location-search"', false);
    }

    protected function findFirstAvailableDate(StoreSetting $storeSetting): string
    {
        for ($offset = 1; $offset <= 30; $offset++) {
            $candidate = Carbon::today()->addDays($offset)->toDateString();
            $check = $storeSetting->checkScheduleDate($candidate);
            if ($check['available']) {
                return $candidate;
            }
        }

        return Carbon::today()->addDay()->toDateString();
    }
}
