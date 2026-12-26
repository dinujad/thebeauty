<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mintpay "Buy Now Pay Later" gateway (web integration, API v2).
 *
 * The server submits the order and receives a checkout link for the shopper. After the
 * shopper returns, only the Payment Status API decides whether the order was paid.
 */
class MintpayGateway
{
    private const ENDPOINT = '/api/v2/purchase/merchant-gateway/';

    /**
     * Whether the credentials needed to take payments are configured.
     */
    public static function isConfigured(): bool
    {
        return filled(config('services.mintpay.merchant_id')) && filled(config('services.mintpay.api_token'));
    }

    /**
     * Whether Mintpay is configured and switched on in the admin settings.
     */
    public static function isAvailable(): bool
    {
        return setting('payment_mintpay_enabled', '1') === '1' && self::isConfigured();
    }

    /**
     * Submit an order and get the link the shopper pays on.
     *
     * @return array{id: string, checkout_link: string}|null Null when Mintpay could not be reached or refused the order.
     */
    public function createPurchase(Order $order, string $reference, string $successUrl, string $failUrl, string $ip): ?array
    {
        $created = $order->created_at->format('Y-m-d H:i:s');

        $data = $this->send('order submission', $reference, fn (PendingRequest $http) => $http->post(self::ENDPOINT, [
            'merchant_id' => (string) config('services.mintpay.merchant_id'),
            'order_id' => $reference,
            'total_price' => number_format((float) $order->total, 2, '.', ''),
            'channel' => 'ONL',
            'checkout_option' => 'WEB',
            'customer_email' => (string) $order->email,
            'customer_telephone' => (string) $order->phone,
            'ip' => $ip,
            'x_forwarded_for' => $ip,
            'delivery_street' => (string) $order->address,
            'delivery_region' => (string) ($order->district ?: $order->city),
            'delivery_postcode' => (string) $order->postcode,
            'cart_created_date' => $created,
            'cart_updated_date' => $created,
            'success_url' => $successUrl,
            'fail_url' => $failUrl,
            'products' => $order->items->map(fn (OrderItem $item) => [
                'name' => (string) $item->name,
                'product_id' => (string) ($item->product_id ?: $item->sku ?: 'item'),
                'sku' => (string) ($item->options ?: $item->sku),
                'quantity' => (int) $item->quantity,
                'unit_price' => number_format((float) $item->price, 2, '.', ''),
                'created_date' => $created,
                'updated_date' => $created,
            ])->values()->all(),
        ]));

        // The guide calls this field "id", the API returns it as "uid".
        $id = (string) ($data['uid'] ?? $data['id'] ?? '');
        $link = (string) ($data['checkout_link'] ?? '');

        return $id !== '' && str_starts_with($link, 'https://') ? ['id' => $id, 'checkout_link' => $link] : null;
    }

    /**
     * Ask Mintpay whether a purchase was approved for exactly this order and amount.
     *
     * Mintpay also answers "Rejected" while the shopper has not paid yet, so anything but "Approved" only means "not paid so far".
     */
    public function isApproved(Order $order, string $reference, string $purchaseId): bool
    {
        // The trailing slash is required: without it the API answers with a redirect.
        $data = $this->send('status', $reference, fn (PendingRequest $http) => $http->get(self::ENDPOINT.'status-purchase/', [
            'merchant_id' => (string) config('services.mintpay.merchant_id'),
            'purchase_id' => $purchaseId,
        ]));

        if (($data['status'] ?? null) !== 'Approved') {
            return false;
        }

        $matches = (string) ($data['order_id'] ?? '') === $reference
            && abs((float) ($data['total_price'] ?? 0) - (float) $order->total) < 0.01;
        if (! $matches) {
            Log::warning('Mintpay approved a purchase that does not match the order', ['reference' => $reference]);
        }

        return $matches;
    }

    /**
     * Re-check the latest payment attempt of an order and mark it paid when Mintpay approved it.
     */
    public function refresh(Order $order): bool
    {
        if ($order->payment_status === 'unpaid' && $order->payment_reference && $order->transaction_id && self::isConfigured()
            && $this->isApproved($order, $order->payment_reference, $order->transaction_id)) {
            $order->markAsPaid($order->transaction_id);
        }

        return $order->payment_status === 'paid';
    }

    /**
     * Send a request and return the "data" object of a successful response.
     *
     * @param  callable(PendingRequest): Response  $request
     * @return array<string, mixed>|null
     */
    private function send(string $action, string $reference, callable $request): ?array
    {
        try {
            $response = $request(Http::baseUrl(rtrim((string) config('services.mintpay.base_url'), '/'))
                ->withHeaders(['Authorization' => 'Token '.config('services.mintpay.api_token')])
                ->acceptJson()->timeout(20));
        } catch (\Throwable $e) {
            Log::warning('Mintpay '.$action.' failed', ['reference' => $reference, 'error' => $e->getMessage()]);

            return null;
        }

        $data = $response->json('data');
        if (! $response->successful() || ! is_array($data)) {
            Log::warning('Mintpay '.$action.' unexpected response', ['reference' => $reference, 'http' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return null;
        }

        return $data;
    }
}
