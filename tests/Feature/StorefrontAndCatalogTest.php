<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memastikan landing page dan seluruh halaman informasi publik tampil lengkap.
     */
    public function test_public_storefront_and_information_pages_render_successfully(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Brownies Kelana')
            ->assertSee('Brownies Original')
            ->assertSee('Sushi Crab Bake');

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Grand Royal Regency');

        $this->get(route('orders.guide'))
            ->assertOk();

        $this->get(route('shipping.info'))
            ->assertOk()
            ->assertSee('Bank bjb Kanwil V');

        $this->get(route('allergen.info'))
            ->assertOk();

        $this->get(route('privacy'))
            ->assertOk();

        $this->get(route('terms'))
            ->assertOk();
    }

    /**
     * Memastikan pencarian produk, filter kategori, filter K3Mart, dan halaman detail bekerja akurat.
     */
    public function test_catalog_filters_and_product_detail_page_work_correctly(): void
    {
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Brownies Original')
            ->assertSee('Basque Burnt Cheesecake')
            ->assertSee('Camilan');

        $this->get(route('products.index', ['kategori' => 'camilan']))
            ->assertOk()
            ->assertSee('Dimsum Ayam Mentai');

        $this->get(route('products.index', ['q' => 'Cheesecake']))
            ->assertOk()
            ->assertSee('Basque Burnt Cheesecake')
            ->assertDontSee('Dimsum Ayam Mentai');

        $this->get(route('products.index', ['k3mart' => 1]))
            ->assertOk()
            ->assertSee('Sushi Crab Bake')
            ->assertSee('Goguma Ppang');

        $availableProduct = Product::query()->where('slug', 'brownies-original')->firstOrFail();
        $this->get(route('products.show', $availableProduct))
            ->assertOk()
            ->assertSee('Brownies Original')
            ->assertSee('+ Keranjang')
            ->assertSee('Beli Sekarang');

        $soldOutProduct = Product::query()->where('slug', 'matcha-burnt-cheesecake')->firstOrFail();
        $this->get(route('products.show', $soldOutProduct))
            ->assertOk()
            ->assertSee('Stok Habis');
    }

    public function test_favicon_and_shared_view_composer_memoization(): void
    {
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertNotFalse($ico);
        $this->assertGreaterThan(100, strlen($ico));
        $this->assertSame("\x00\x00\x01\x00", substr($ico, 0, 4));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('logo-kelana.png', false);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('logo-kelana.png', false);

        $customer = User::query()->where('role', 'customer')->firstOrFail();
        DB::enableQueryLog();
        $this->actingAs($customer)->get(route('dashboard'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $cartQueries = array_filter($queries, fn (array $q): bool => str_contains($q['query'], '"carts"'));
        $notificationQueries = array_filter($queries, fn (array $q): bool => str_contains($q['query'], 'user_notifications'));
        $this->assertLessThanOrEqual(1, count($cartQueries));
        $this->assertLessThanOrEqual(3, count($notificationQueries));
    }
}
