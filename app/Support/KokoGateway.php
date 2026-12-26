<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Koko "Buy Now Pay Later" gateway (custom API v1).
 *
 * Order create: the shopper's browser POSTs a signed form to /api/merchants/orderCreate.
 * Order view: the server asks /api/merchants/orderView for the real status of a payment.
 * Response URL: Koko POSTs orderId + trnId + status, signed with Koko's private key.
 */
class KokoGateway
{
    /**
     * Whether all credentials needed to take payments are configured.
     */
    public static function isConfigured(): bool
    {
        $config = config('services.koko');

        return filled($config['merchant_id']) && filled($config['api_key']) && filled($config['private_key']) && filled($config['public_key']);
    }

    /**
     * Whether Koko is configured and switched on in the admin settings.
     */
    public static function isAvailable(): bool
    {
        return setting('payment_koko_enabled', '1') === '1' && self::isConfigured();
    }

    /**
     * The amount of one instalment for the given price.
     */
    public static function instalment(float $amount): float
    {
        return round($amount / (int) config('services.koko.installments', 3), 2);
    }

    /**
     * The endpoint the shopper's browser posts the order form to.
     */
    public function checkoutUrl(): string
    {
        return rtrim(config('services.koko.base_url'), '/').'/api/merchants/orderCreate';
    }

    /**
     * Build the signed form fields for an orderCreate request.
     *
     * @param  array{return: string, cancel: string, response: string}  $urls
     * @return array<string, string>
     */
    public function orderCreateFields(Order $order, string $reference, array $urls): array
    {
        $config = config('services.koko');
        $itemCount = (int) $order->items()->sum('quantity');

        $fields = [
            '_mId' => (string) $config['merchant_id'],
            'api_key' => (string) $config['api_key'],
            '_returnUrl' => $urls['return'],
            '_cancelUrl' => $urls['cancel'],
            '_responseUrl' => $urls['response'],
            '_amount' => number_format((float) $order->total, 2, '.', ''),
            '_currency' => (string) setting('currency_code', 'LKR'),
            '_reference' => $reference,
            '_orderId' => $reference,
            '_pluginName' => (string) $config['plugin_name'],
            '_pluginVersion' => (string) $config['plugin_version'],
            '_description' => 'Order '.$order->number.' ('.$itemCount.' '.($itemCount === 1 ? 'item' : 'items').')',
            '_firstName' => $this->clean($order->first_name),
            '_lastName' => $this->clean($order->last_name ?: $order->first_name),
            '_email' => (string) $order->email,
        ];

        $fields['dataString'] = $fields['_mId'].$fields['_amount'].$fields['_currency'].$fields['_pluginName']
            .$fields['_pluginVersion'].$fields['_returnUrl'].$fields['_cancelUrl'].$fields['_orderId']
            .$fields['_reference'].$fields['_firstName'].$fields['_lastName'].$fields['_email']
            .$fields['_description'].$fields['api_key'].$fields['_responseUrl'];
        $fields['signature'] = $this->sign($fields['dataString']);

        return $fields;
    }

    /**
     * Ask Koko for the current status of a payment.
     *
     * @return array{status: string, trnId: ?string}|null Null when Koko could not be reached or refused the request.
     */
    public function orderView(string $reference): ?array
    {
        $config = config('services.koko');
        $fields = [
            '_mId' => (string) $config['merchant_id'],
            'api_key' => (string) $config['api_key'],
            '_orderId' => $reference,
            '_pluginName' => (string) $config['plugin_name'],
            '_pluginVersion' => (string) $config['plugin_version'],
        ];
        $fields['signature'] = $this->sign($fields['_mId'].$fields['_pluginName'].$fields['_pluginVersion'].$fields['_orderId'].$fields['api_key']);

        try {
            $response = Http::asForm()->acceptJson()->timeout(20)
                ->post(rtrim($config['base_url'], '/').'/api/merchants/orderView', $fields);
        } catch (\Throwable $e) {
            Log::warning('Koko orderView failed', ['reference' => $reference, 'error' => $e->getMessage()]);

            return null;
        }

        // Koko wraps the payment in "content": {"status":"OK","content":{"orderId":..,"trnId":..,"status":"PENDING","signature":..}}
        $content = $response->json('content');
        if (! $response->successful() || ! is_array($content) || ! isset($content['status'])) {
            Log::warning('Koko orderView unexpected response', ['reference' => $reference, 'http' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return null;
        }

        $status = strtoupper((string) $content['status']);
        $trnId = (string) ($content['trnId'] ?? '');
        $orderId = (string) ($content['orderId'] ?? '');
        if ($orderId !== $reference || ! $this->verifyResponse($orderId, $trnId, $status, (string) ($content['signature'] ?? ''))) {
            Log::warning('Koko orderView signature not verified', ['reference' => $reference]);

            return null;
        }

        return ['status' => $status, 'trnId' => $trnId ?: null];
    }

    /**
     * Verify a signature Koko made over orderId + trnId + status.
     */
    public function verifyResponse(string $orderId, string $trnId, string $status, string $signature): bool
    {
        $publicKey = openssl_pkey_get_public($this->pem((string) config('services.koko.public_key'), 'PUBLIC KEY'));
        $raw = base64_decode($signature, true);
        if ($publicKey === false || $raw === false) {
            return false;
        }

        return openssl_verify($orderId.$trnId.$status, $raw, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * RSA-SHA256 sign a data string with the merchant private key and base64 encode it.
     */
    public function sign(string $data): string
    {
        $privateKey = openssl_pkey_get_private($this->pem((string) config('services.koko.private_key'), 'RSA PRIVATE KEY'));
        if ($privateKey === false || ! openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Koko private key is missing or invalid.');
        }

        return base64_encode($signature);
    }

    /**
     * Turn a key from .env (with literal "\n", real newlines or no header at all) into a valid PEM block.
     */
    private function pem(string $key, string $label): string
    {
        $key = trim(str_replace(['\\n', "\r"], ["\n", ''], $key));
        if (str_contains($key, '-----BEGIN')) {
            if (preg_match('/-----BEGIN ([A-Z ]+)-----(.+?)-----END/s', $key, $m)) {
                $label = $m[1];
                $key = $m[2];
            }
        }
        $body = preg_replace('/\s+/', '', $key);

        return "-----BEGIN {$label}-----\n".chunk_split($body, 64, "\n")."-----END {$label}-----\n";
    }

    /**
     * Keep names to plain text so the signed string matches what Koko receives.
     */
    private function clean(?string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $value));
    }
}
