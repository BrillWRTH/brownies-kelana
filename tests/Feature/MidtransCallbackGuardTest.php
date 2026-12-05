<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransCallbackGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY');
    }

    /**
     * Memastikan webhook Midtrans menolak nominal tidak cocok dan status final tidak bisa ditimpa mundur.
     */
    public function test_webhook_rejects_amount_mismatch_and_keeps_final_status(): void
    {
        Http::fake();
        $this->partialMock(MidtransService::class, function ($mock): void {
            $mock->shouldAllowMockingProtectedMethods();
            $mock->shouldReceive('requestSnapTransaction')->andReturn([
                'token' => 'snap-token-guard-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-guard-test',
            ]);
        });

        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $fudgy = Product::query()->where('slug', 'brownies-original')->with('variants')->firstOrFail();
        $openDate = $this->findFirstAvailableDate(StoreSetting::current());

        $this->actingAs($customer)->post(route('cart.items.store'), [
            'product_id' => $fudgy->id,
            'product_variant_id' => $fudgy->variants->first()->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'delivery_type' => 'pickup',
            'pickup_location_id' => PickupLocation::query()->where('is_active', true)->firstOrFail()->id,
            'recipient_name' => $customer->name,
            'recipient_phone' => '081234567890',
            'scheduled_date' => $openDate,
            'scheduled_time_slot' => '09.00-11.00 WIB',
            'payment_method' => 'midtrans_snap',
        ])->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();
        $payment = $order->latestPayment;
        $midtransOrderId = $payment->midtrans_order_id;
        $serverKey = config('services.midtrans.server_key');

        $gross = (string) $order->total_amount;
        $signature = fn (string $code, string $amount): string => hash('sha512', $midtransOrderId.$code.$amount.$serverKey);

        // 1. Nominal tidak cocok -> 400, payment tidak berubah
        $this->post('/midtrans/callback', [
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-trx-mismatch',
            'status_code' => '200',
            'gross_amount' => '999999',
            'signature_key' => $signature('200', '999999'),
            'order_id' => $midtransOrderId,
        ])->assertStatus(400);

        $payment->refresh();
        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->paid_at);

        // 2. Settlement valid -> lunas
        $this->post('/midtrans/callback', [
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-trx-ok',
            'status_code' => '200',
            'gross_amount' => $gross,
            'signature_key' => $signature('200', $gross),
            'order_id' => $midtransOrderId,
        ])->assertStatus(200);

        $payment->refresh();
        $this->assertSame('settlement', $payment->status);
        $this->assertSame('midtrans-trx-ok', $payment->transaction_id);
        $paidAt = $payment->paid_at;
        $this->assertNotNull($paidAt);

        // 3. Callback gagal menyusul tidak bisa menimpa status final settlement
        $this->post('/midtrans/callback', [
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'failure',
            'transaction_id' => 'midtrans-trx-late-fail',
            'status_code' => '400',
            'gross_amount' => $gross,
            'signature_key' => $signature('400', $gross),
            'order_id' => $midtransOrderId,
        ])->assertStatus(200);

        $payment->refresh();
        $this->assertSame('settlement', $payment->status);
        $this->assertSame('midtrans-trx-ok', $payment->transaction_id);
        $this->assertTrue($paidAt->equalTo($payment->paid_at));
    }

    protected function findFirstAvailableDate(StoreSetting $storeSetting): string
    {
        for ($offset = 1; $offset <= 30; $offset++) {
            $candidate = Carbon::today()->addDays($offset)->toDateString();
            if ($storeSetting->checkScheduleDate($candidate)['available']) {
                return $candidate;
            }
        }

        return Carbon::today()->addDay()->toDateString();
    }
}
