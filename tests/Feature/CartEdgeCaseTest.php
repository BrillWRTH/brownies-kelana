<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memastikan pelanggan tidak bisa mengubah/hapus item keranjang milik pelanggan lain (IDOR).
     */
    public function test_customer_cannot_touch_another_customers_cart_item(): void
    {
        $owner = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $intruder = User::factory()->create();
        $product = Product::query()->with('variants')->where('is_active', true)->where('is_available', true)->firstOrFail();

        $this->actingAs($owner)->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()?->id,
            'quantity' => 1,
        ])->assertRedirect();

        $item = CartItem::query()->where('cart_id', Cart::query()->where('user_id', $owner->id)->firstOrFail()->id)->firstOrFail();

        $this->actingAs($intruder);

        $this->patch(route('cart.items.update', $item), ['quantity' => 9])->assertForbidden();
        $this->patch(route('cart.items.toggle-select', $item), ['is_selected' => false])->assertForbidden();
        $this->delete(route('cart.items.destroy', $item))->assertForbidden();

        $this->assertSame(1, $item->fresh()->quantity);
        $this->assertNotNull($item->fresh());
    }

    /**
     * Memastikan kuantitas keranjang dibatasi 0-50 dan kuantitas 0 menghapus item.
     */
    public function test_cart_quantity_bounds_and_zero_deletes_item(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $product = Product::query()->with('variants')->where('is_active', true)->where('is_available', true)->firstOrFail();

        $this->actingAs($customer);

        // Melebihi batas 50 ditolak validasi
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()?->id,
            'quantity' => 51,
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        // Negatif ditolak validasi
        $this->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()?->id,
            'quantity' => -3,
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()?->id,
            'quantity' => 2,
        ])->assertRedirect();

        $item = CartItem::query()->where('cart_id', Cart::query()->where('user_id', $customer->id)->firstOrFail()->id)->firstOrFail();

        // Kuantitas 0 menghapus item
        $this->patch(route('cart.items.update', $item), ['quantity' => 0])->assertRedirect();
        $this->assertNull($item->fresh());
    }

    /**
     * Memastikan penambahan item identik menumpuk dan dibatasi maksimal 50 (aman dari race form double-submit).
     */
    public function test_repeated_add_merges_quantity_and_caps_at_fifty(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $product = Product::query()->with('variants')->where('is_active', true)->where('is_available', true)->firstOrFail();
        $payload = [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()?->id,
            'quantity' => 30,
        ];

        $this->actingAs($customer);
        $this->post(route('cart.items.store'), $payload)->assertRedirect();
        $this->post(route('cart.items.store'), $payload)->assertRedirect();

        $item = CartItem::query()->where('cart_id', Cart::query()->where('user_id', $customer->id)->firstOrFail()->id)->firstOrFail();
        $this->assertSame(1, Cart::query()->where('user_id', $customer->id)->firstOrFail()->items()->count());
        $this->assertSame(50, $item->quantity);
    }

    /**
     * Memastikan varian milik produk lain ditolak dan akun admin diblokir dari keranjang.
     */
    public function test_variant_from_another_product_and_admin_cart_access_are_rejected(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $products = Product::query()
            ->with('variants')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereHas('variants')
            ->take(2)
            ->get();
        $this->assertCount(2, $products);

        // Varian produk kedua dikirim bersama produk pertama -> varian tidak ditemukan di produk, ditolak
        $this->actingAs($customer)->postJson(route('cart.items.store'), [
            'product_id' => $products[0]->id,
            'product_variant_id' => $products[1]->variants->first()->id,
            'quantity' => 1,
        ])->assertStatus(422);

        // Admin ditolak dari store keranjang (JSON & HTML)
        $this->actingAs($admin)->postJson(route('cart.items.store'), [
            'product_id' => $products[0]->id,
            'quantity' => 1,
        ])->assertForbidden();

        $this->actingAs($admin)->get(route('cart.index'))->assertRedirect(route('admin.dashboard'));
    }
}
