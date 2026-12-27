<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\MintpayGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MintpayPaymentController extends Controller
{
    public function __construct(private MintpayGateway $mintpay) {}

    /**
     * Submit the order to Mintpay and send the shopper to its payment page.
     */
    public function pay(Request $request, string $number): RedirectResponse
    {
        $order = Order::with('items')->where('number', $number)->firstOrFail();
        abort_unless(session('last_order') === $number || (auth()->id() && auth()->id() === $order->user_id), 403);

        $thanks = redirect()->route('checkout.thanks', $number);
        if ($order->payment_method !== 'mintpay' || $order->payment_status !== 'unpaid' || ! MintpayGateway::isConfigured()) {
            return $thanks;
        }

        // Never start a second payment when the previous attempt already went through.
        if ($this->mintpay->refresh($order)) {
            return $thanks->with('success', 'Payment received with Mintpay. Thank you!');
        }

        $reference = $order->number.'-'.Str::upper(Str::random(4));
        $url = route('mintpay.return', $reference);
        $purchase = $this->mintpay->createPurchase($order, $reference, $url, $url, (string) $request->ip());
        if (! $purchase) {
            return $thanks->with('error', 'Mintpay is not available right now. Please try again in a moment.');
        }

        $order->update(['payment_reference' => $reference, 'transaction_id' => $purchase['id']]);
        // Remember each attempt, so paying in an older tab is still recognised.
        session(['mintpay_'.$reference => $purchase['id']]);

        return redirect()->away($purchase['checkout_link']);
    }

    /**
     * Mintpay sends the shopper back here. It runs without the session, so a cross-site POST
     * cannot replace the shopper's session cookie; we bounce to a normal GET page.
     */
    public function back(string $reference): RedirectResponse
    {
        return redirect()->route('mintpay.complete', $reference);
    }

    /**
     * Confirm the payment with Mintpay's API and show the order.
     */
    public function complete(string $reference): RedirectResponse
    {
        $order = Order::forPaymentReference($reference, 'mintpay')->firstOrFail();
        $purchaseId = session('mintpay_'.$reference, $order->payment_reference === $reference ? $order->transaction_id : null);

        if ($order->payment_status === 'unpaid' && $purchaseId && $this->mintpay->isApproved($order, $reference, $purchaseId)) {
            $order->markAsPaid($purchaseId);
        }

        $redirect = redirect()->route('checkout.thanks', $order->number);

        return $order->payment_status === 'paid'
            ? $redirect->with('success', 'Payment received with Mintpay. Thank you!')
            : $redirect->with('error', 'Your Mintpay payment was not completed. You can try again below.');
    }
}
