<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Memastikan pendaftaran pelanggan baru menghasilkan kode CUS-XXXX, notifikasi verifikasi, dan rute verifikasi bertanda tangan.
     */
    public function test_customer_can_register_and_verify_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Rani Kusuma',
            'email' => 'rani@example.com',
            'phone' => '081299998888',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'rani@example.com')->firstOrFail();
        $this->assertStringStartsWith('CUS-', (string) $user->customer_code);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) use ($user): bool {
            $html = (string) $notification->toMail($user)->render();

            return $notification instanceof VerifyEmail
                && $notification instanceof ShouldQueue
                && str_contains($html, 'logo-kelana.png')
                && str_contains($html, 'Verifikasi Email');
        });

        $signedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($signedUrl)
            ->assertRedirect(route('verification.verified'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    /**
     * Memastikan item keranjang tamu digabung ke akun pelanggan saat login dan akun nonaktif diblokir.
     */
    public function test_login_merges_guest_cart_and_inactive_accounts_are_blocked(): void
    {
        $product = Product::query()->where('slug', 'brownies-original')->with('variants')->firstOrFail();

        // Tambahkan item ke keranjang sebagai tamu terlebih dahulu
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'product_variant_id' => $product->variants->first()->id,
            'quantity' => 2,
        ])->assertRedirect();

        $guestCart = Cart::query()->whereNull('user_id')->latest('id')->firstOrFail();
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();

        $this->withCookie(config('session.cookie'), $guestCart->session_id)
            ->post(route('login.attempt'), [
                'email' => $customer->email,
                'password' => 'password',
            ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($customer);
        $cart = Cart::query()->where('user_id', $customer->id)->with('items')->firstOrFail();
        $this->assertTrue($cart->items->contains('product_id', $product->id));

        // Nonaktifkan akun dan pastikan akses login serta rute terproteksi ditolak
        $customer->update([
            'is_active' => false,
            'deactivated_reason' => 'Pelanggaran kebijakan.',
            'deactivated_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    /**
     * Memastikan alur reset kata sandi memperbarui password pengguna secara valid.
     */
    public function test_customer_can_reset_password_with_broker_token(): void
    {
        Notification::fake();

        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();

        $this->post(route('password.email'), [
            'email' => $customer->email,
        ])->assertRedirect();

        Notification::assertSentTo($customer, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($customer): bool {
            $html = (string) $notification->toMail($customer)->render();

            return $notification instanceof ShouldQueue
                && str_contains($html, 'logo-kelana.png')
                && str_contains($html, 'Atur Ulang Kata Sandi');
        });

        $token = Password::createToken($customer);

        $this->get(route('password.reset', ['token' => $token, 'email' => $customer->email]))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'passwordbaru99',
            'password_confirmation' => 'passwordbaru99',
        ])->assertRedirect(route('password.success'));

        $this->post(route('login.attempt'), [
            'email' => $customer->email,
            'password' => 'passwordbaru99',
        ])->assertRedirect(route('dashboard'));
    }

    /**
     * Memastikan pemisahan portal login admin & pelanggan serta pembatasan akses halaman pelanggan untuk admin.
     */
    public function test_admin_cannot_login_via_customer_form_and_login_portals_stay_separated(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();

        // 1. Admin mencoba login melalui form login pelanggan -> ditolak & tetap guest
        $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // 2. Customer mencoba login melalui form login admin -> ditolak
        $this->post(route('admin.login.attempt'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // 3. Customer yang sudah login tidak bisa membuka form login admin sebelum keluar
        $this->actingAs($customer)
            ->get(route('admin.login'))
            ->assertRedirect(route('dashboard'));

        // 4. Admin yang sudah login dialihkan dari form login pelanggan, halaman beranda & dashboard pelanggan ke panel admin
        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('checkout.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    /**
     * Memastikan pelanggan yang belum verifikasi email dialihkan ke halaman verifikasi saat mencoba checkout.
     */
    public function test_unverified_customer_is_redirected_from_checkout_to_verification_notice(): void
    {
        $unverifiedCustomer = User::query()->where('email', 'sari@example.com')->firstOrFail();
        $this->assertNull($unverifiedCustomer->email_verified_at);

        $this->actingAs($unverifiedCustomer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('verification.notice'));
    }

    /**
     * Memastikan kolom honeypot anti-bot menolak pendaftaran otomatis dan tidak menyimpan ke database.
     */
    public function test_honeypot_field_blocks_automated_bot_registration(): void
    {
        $initialUserCount = User::query()->count();

        $response = $this->post(route('register.store'), [
            'name' => 'Spam Bot',
            'email' => 'bot@spammer.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'agree_terms' => '1',
            'website_hp' => 'http://spam-link.xyz',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertSame($initialUserCount, User::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'bot@spammer.test']);
    }
}
