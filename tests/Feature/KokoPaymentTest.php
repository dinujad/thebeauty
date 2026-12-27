<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\Instalments;
use App\Support\KokoGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KokoPaymentTest extends TestCase
{
    use RefreshDatabase;

    private string $kokoPrivateKey;

    protected function setUp(): void
    {
        parent::setUp();

        // One test-only key pair: we sign as the merchant and as "Koko", and verify with the same pair.
        $this->kokoPrivateKey = file_get_contents(base_path('tests/Fixtures/koko-test-private.pem'));

        config()->set('services.koko', array_merge(config('services.koko'), [
            'base_url' => 'https://koko.test',
            'merchant_id' => 'merchant123',
            'api_key' => 'apikey123',
            'private_key' => $this->kokoPrivateKey,
            'public_key' => file_get_contents(base_path('tests/Fixtures/koko-test-public.pem')),
        ]));
    }

    public function test_pay_page_posts_a_signed_order_to_koko(): void
    {
        $order = $this->kokoOrder();

        $response = $this->withSession(['last_order' => $order->number])->get(route('koko.pay', $order->number));

        $response->assertOk()
            ->assertSee('action="https://koko.test/api/merchants/orderCreate"', false)
            ->assertSee('name="signature"', false)
            ->assertSee('value="3000.00"', false);

        $reference = $order->fresh()->payment_reference;
        $this->assertStringStartsWith($order->number.'-', $reference);

        $fields = app(KokoGateway::class)->orderCreateFields($order->fresh(), $reference, [
            'return' => route('koko.return', $reference),
            'cancel' => route('koko.cancel', $reference),
            'response' => route('koko.notify', $reference),
        ]);
        $this->assertSame('merchant1233000.00LKR', substr($fields['dataString'], 0, 21));
        $this->assertStringEndsWith('apikey123'.route('koko.notify', $reference), $fields['dataString']);
    }

    public function test_pay_page_is_forbidden_for_other_visitors(): void
    {
        $order = $this->kokoOrder();

        $this->get(route('koko.pay', $order->number))->assertForbidden();
    }

    public function test_signed_notification_marks_the_order_paid(): void
    {
        $order = $this->kokoOrder(['number' => 'TB1', 'payment_reference' => 'TB1-ABCD']);

        $this->post(route('koko.notify', 'TB1-ABCD'), [
            'orderId' => 'TB1-ABCD', 'trnId' => 'trn999', 'status' => 'SUCCESS',
            'signature' => $this->kokoSign('TB1-ABCDtrn999SUCCESS'),
        ])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->status);
        $this->assertSame('trn999', $order->transaction_id);
    }

    public function test_payment_of_an_earlier_attempt_is_still_recorded(): void
    {
        $order = $this->kokoOrder(['number' => 'TB1', 'payment_reference' => 'TB1-NEWR']);

        $this->post(route('koko.notify', 'TB1-ABCD'), [
            'orderId' => 'TB1-ABCD', 'trnId' => 'trn999', 'status' => 'SUCCESS',
            'signature' => $this->kokoSign('TB1-ABCDtrn999SUCCESS'),
        ])->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_forged_notification_is_checked_with_koko_and_ignored(): void
    {
        Http::fake(['koko.test/*' => Http::response($this->viewResponse('TB1-ABCD', 'trn999', 'PENDING'))]);
        $order = $this->kokoOrder(['number' => 'TB1', 'payment_reference' => 'TB1-ABCD']);

        $this->post(route('koko.notify', 'TB1-ABCD'), [
            'orderId' => 'TB1-ABCD', 'trnId' => 'trn999', 'status' => 'SUCCESS', 'signature' => base64_encode('forged'),
        ])->assertOk();

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_return_confirms_payment_with_order_view(): void
    {
        Http::fake(['koko.test/api/merchants/orderView' => Http::response($this->viewResponse('TB1-ABCD', 'trn777', 'SUCCESS'))]);
        $order = $this->kokoOrder(['number' => 'TB1', 'payment_reference' => 'TB1-ABCD']);

        $this->post(route('koko.return', 'TB1-ABCD'))->assertRedirect(route('koko.complete', 'TB1-ABCD'));
        $this->get(route('koko.complete', 'TB1-ABCD'))->assertRedirect(route('checkout.thanks', $order->number));

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('trn777', $order->fresh()->transaction_id);
    }

    public function test_unpaid_return_leaves_the_order_pending(): void
    {
        Http::fake(['koko.test/api/merchants/orderView' => Http::response($this->viewResponse('TB1-ABCD', 'trn777', 'CANCELED'))]);
        $order = $this->kokoOrder(['number' => 'TB1', 'payment_reference' => 'TB1-ABCD']);

        $this->get(route('koko.complete', 'TB1-ABCD'))->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_thank_you_page_offers_a_retry_for_unpaid_koko_orders(): void
    {
        $order = $this->kokoOrder();

        $this->withSession(['last_order' => $order->number])->get(route('checkout.thanks', $order->number))
            ->assertOk()
            ->assertSee('Your Koko payment is not completed yet.')
            ->assertSee(route('koko.pay', $order->number), false);
    }

    public function test_instalment_is_a_third_of_the_price(): void
    {
        $this->assertSame(1965.0, Instalments::amount(5895));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function kokoOrder(array $attributes = []): Order
    {
        return Order::create($attributes + [
            'number' => 'TB'.random_int(100000, 999999), 'first_name' => 'Nimali', 'last_name' => 'Perera',
            'email' => 'nimali@example.com', 'phone' => '0711221222', 'address' => '12 Galle Road', 'city' => 'Hikkaduwa',
            'status' => 'pending', 'payment_method' => 'koko', 'payment_status' => 'unpaid',
            'subtotal' => 3000, 'discount' => 0, 'shipping' => 0, 'total' => 3000,
        ]);
    }

    private function kokoSign(string $data): string
    {
        openssl_sign($data, $signature, $this->kokoPrivateKey, OPENSSL_ALGO_SHA256);

        return base64_encode($signature);
    }

    /**
     * @return array{status: string, statusCode: int, content: array<string, string>}
     */
    private function viewResponse(string $orderId, string $trnId, string $status): array
    {
        return ['status' => 'OK', 'statusCode' => 200, 'content' => [
            'orderId' => $orderId, 'trnId' => $trnId, 'status' => $status, 'signature' => $this->kokoSign($orderId.$trnId.$status),
        ]];
    }
}
