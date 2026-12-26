<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\KokoGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KokoPaymentController extends Controller
{
    public function __construct(private KokoGateway $koko) {}

    /**
     * Show the auto-submitting form that sends the shopper to Koko.
     */
    public function pay(string $number): View|RedirectResponse
    {
        $order = Order::where('number', $number)->firstOrFail();
        abort_unless(session('last_order') === $number || (auth()->id() && auth()->id() === $order->user_id), 403);

        if ($order->payment_method !== 'koko' || $order->payment_status === 'paid' || ! KokoGateway::isConfigured()) {
            return redirect()->route('checkout.thanks', $number);
        }

        // Koko needs a new, unique order id for every payment attempt.
        $reference = $order->number.'-'.Str::upper(Str::random(4));
        $order->update(['payment_reference' => $reference]);

        $fields = $this->koko->orderCreateFields($order, $reference, [
            'return' => route('koko.return', $reference),
            'cancel' => route('koko.cancel', $reference),
            'response' => route('koko.notify', $reference),
        ]);

        seo()->title('Redirecting to Koko')->noindex();

        return view('checkout.koko-redirect', ['action' => $this->koko->checkoutUrl(), 'fields' => $fields, 'order' => $order]);
    }

    /**
     * Koko sends the shopper back here (success, failure or cancel). It runs without the session,
     * so a cross-site POST cannot replace the shopper's session cookie; we bounce to a normal GET page.
     */
    public function back(string $reference): RedirectResponse
    {
        return redirect()->route('koko.complete', $reference);
    }

    /**
     * Confirm the payment with Koko's API and show the order.
     */
    public function complete(string $reference): RedirectResponse
    {
        $order = Order::where('payment_reference', $reference)->firstOrFail();

        if ($order->payment_status !== 'paid') {
            $result = $this->koko->orderView($reference);
            if ($result && $result['status'] === 'SUCCESS') {
                $this->markPaid($order, $result['trnId']);
            }
        }

        $redirect = redirect()->route('checkout.thanks', $order->number);

        return $order->fresh()->payment_status === 'paid'
            ? $redirect->with('success', 'Payment received with Koko. Thank you!')
            : $redirect->with('error', 'Your Koko payment was not completed. You can try again below.');
    }

    /**
     * Server-to-server notification from Koko after a successful payment.
     */
    public function notify(Request $request, string $reference): Response
    {
        $order = Order::where('payment_reference', $reference)->first();
        if (! $order) {
            return response('Unknown order', 404);
        }

        $orderId = (string) $request->input('orderId');
        $trnId = (string) $request->input('trnId');
        $status = strtoupper((string) $request->input('status'));
        $signature = (string) $request->input('signature');

        $verified = $orderId === $reference && $this->koko->verifyResponse($orderId, $trnId, $status, $signature);
        if (! $verified) {
            // Never trust an unsigned message: ask Koko directly instead.
            Log::notice('Koko notification signature not verified; checking with orderView', ['reference' => $reference]);
            $result = $this->koko->orderView($reference);
            $status = $result['status'] ?? 'UNKNOWN';
            $trnId = $result['trnId'] ?? $trnId;
        }

        if ($status === 'SUCCESS') {
            $this->markPaid($order, $trnId);
        }

        return response('OK');
    }

    /**
     * Record a successful Koko payment on the order.
     */
    private function markPaid(Order $order, ?string $transactionId): void
    {
        if ($order->payment_status === 'paid') {
            return;
        }

        $order->update([
            'payment_status' => 'paid',
            'status' => $order->status === 'pending' ? 'processing' : $order->status,
            'transaction_id' => $transactionId ?: $order->transaction_id,
        ]);
    }
}
