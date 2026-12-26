<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Support\Instalments;
use App\Support\MintpayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MintpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.mintpay', ['base_url' => 'https://mintpay.test', 'merchant_id' => 'mp1', 'api_token' => 'token123']);
        Http::preventStrayRequests();
    }

    public function test_pay_submits_the_order_and_redirects_to_mintpay(): void
    {
        Http::fake(['mintpay.test/*' => Http::response(['message' => 'Success', 'code' => 201, 'data' => ['uid' => 'UID1', 'checkout_link' => 'https://gateway.test/pay/UID1']], 201)]);
        $order = $this->mintpayOrder();

        $this->withSession(['last_order' => 'TB1'])->get(route('mintpay.pay', 'TB1'))->assertRedirect('https://gateway.test/pay/UID1');

        $order->refresh();
        $this->assertSame('UID1', $order->transaction_id);
        $this->assertStringStartsWith('TB1-', $order->payment_reference);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://mintpay.test/api/v2/purchase/merchant-gateway/'
            && $request->hasHeader('Authorization', 'Token token123')
            && $request['order_id'] === $order->payment_reference
            && $request['total_price'] === '3000.00'
            && $request['channel'] === 'ONL'
            && $request['products'][0]['quantity'] === 2);
    }

    public function test_pay_is_forbidden_for_other_visitors(): void
    {
        $this->mintpayOrder();

        $this->get(route('mintpay.pay', 'TB1'))->assertForbidden();
    }

    public function test_pay_shows_an_error_when_mintpay_refuses_the_order(): void
    {
        Http::fake(['mintpay.test/*' => Http::response(['message' => 'Failed', 'code' => 400, 'data' => 'Invalid data format'], 400)]);
        $this->mintpayOrder();

        $this->withSession(['last_order' => 'TB1'])->get(route('mintpay.pay', 'TB1'))
            ->assertRedirect(route('checkout.thanks', 'TB1'))->assertSessionHas('error');
    }

    public function test_approved_payment_marks_the_order_paid(): void
    {
        $this->fakeStatus('Approved');
        $order = $this->mintpayOrder(['payment_reference' => 'TB1-ABCD', 'transaction_id' => 'UID1']);

        $this->post(route('mintpay.return', 'TB1-ABCD'))->assertRedirect(route('mintpay.complete', 'TB1-ABCD'));
        $this->get(route('mintpay.complete', 'TB1-ABCD'))->assertRedirect(route('checkout.thanks', 'TB1'))->assertSessionHas('success');

        $this->assertSame(['paid', 'processing'], [$order->fresh()->payment_status, $order->fresh()->status]);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/status-purchase/?merchant_id=mp1&purchase_id=UID1'));
    }

    public function test_unapproved_payment_leaves_the_order_unpaid_with_a_retry(): void
    {
        $this->fakeStatus('Rejected');
        $order = $this->mintpayOrder(['payment_reference' => 'TB1-ABCD', 'transaction_id' => 'UID1']);

        $this->get(route('mintpay.complete', 'TB1-ABCD'))->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->withSession(['last_order' => 'TB1'])->get(route('checkout.thanks', 'TB1'))->assertSee(route('mintpay.pay', 'TB1'), false);
    }

    public function test_approval_for_another_amount_or_order_is_ignored(): void
    {
        $order = $this->mintpayOrder(['payment_reference' => 'TB1-ABCD', 'transaction_id' => 'UID1']);
        Http::fakeSequence('mintpay.test/*')
            ->push(['data' => ['order_id' => 'TB1-ABCD', 'total_price' => '10.0000', 'status' => 'Approved']])
            ->push(['data' => ['order_id' => 'TB9-ABCD', 'total_price' => '3000.0000', 'status' => 'Approved']]);

        $this->get(route('mintpay.complete', 'TB1-ABCD'));
        $this->get(route('mintpay.complete', 'TB1-ABCD'));

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_retry_does_not_charge_again_when_the_first_attempt_was_paid(): void
    {
        $this->fakeStatus('Approved');
        $order = $this->mintpayOrder(['payment_reference' => 'TB1-ABCD', 'transaction_id' => 'UID1']);

        $this->withSession(['last_order' => 'TB1'])->get(route('mintpay.pay', 'TB1'))->assertRedirect(route('checkout.thanks', 'TB1'));

        $this->assertSame('paid', $order->fresh()->payment_status);
        Http::assertSentCount(1);
    }

    public function test_mintpay_is_hidden_without_keys(): void
    {
        $this->assertContains('Mintpay', array_column(Instalments::providers(), 'name'));

        config()->set('services.mintpay.api_token', null);

        $this->assertFalse(MintpayGateway::isAvailable());
        $this->assertNotContains('Mintpay', array_column(Instalments::providers(), 'name'));
    }

    public function test_checkout_offers_mintpay_and_sends_the_shopper_to_pay(): void
    {
        $product = Product::create(['name' => 'Serum', 'slug' => 'serum', 'sku' => 'S1', 'type' => 'simple', 'price' => 3000, 'regular_price' => 3000, 'manage_stock' => false, 'stock_status' => 'instock', 'status' => 'published']);
        $this->withSession(['cart' => [$product->id.'-0' => ['product_id' => $product->id, 'variation_id' => null, 'qty' => 1]]]);

        $this->get(route('checkout'))->assertOk()->assertSee('value="mintpay"', false)->assertSee('payments/mintpay.png', false);

        $this->post(route('checkout.store'), [
            'first_name' => 'Nimali', 'email' => 'nimali@example.com', 'phone' => '0770000000',
            'address' => '12 Galle Road', 'city' => 'Hikkaduwa', 'payment_method' => 'mintpay',
        ])->assertRedirect(route('mintpay.pay', Order::sole()->number));
    }

    private function fakeStatus(string $status): void
    {
        Http::fake(['mintpay.test/*' => Http::response(['message' => 'x', 'code' => 200, 'data' => ['order_id' => 'TB1-ABCD', 'total_price' => '3000.0000', 'status' => $status]])]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function mintpayOrder(array $attributes = []): Order
    {
        $order = Order::create($attributes + [
            'number' => 'TB1', 'first_name' => 'Nimali', 'last_name' => 'Perera',
            'email' => 'nimali@example.com', 'phone' => '0770000000', 'address' => '12 Galle Road', 'city' => 'Hikkaduwa',
            'status' => 'pending', 'payment_method' => 'mintpay', 'payment_status' => 'unpaid',
            'subtotal' => 3000, 'discount' => 0, 'shipping' => 0, 'total' => 3000,
        ]);
        $order->items()->create(['name' => 'Serum', 'price' => 1500, 'quantity' => 2, 'total' => 3000]);

        return $order;
    }
}
