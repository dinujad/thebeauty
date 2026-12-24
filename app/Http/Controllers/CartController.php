<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        seo()->title('Your Shopping Bag')->noindex();
        $cart = cart();
        $crossSells = $cart->items()->flatMap(fn ($l) => $l->product->crossSells())->unique('id')->take(4);

        return view('cart.index', compact('cart', 'crossSells'));
    }

    public function drawer()
    {
        return response()->json(['html' => view('partials.cart-drawer-items', ['cart' => cart()])->render()] + cart()->summary());
    }

    private function respond(Request $request, bool $ok, string $msg)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $msg, 'html' => view('partials.cart-drawer-items', ['cart' => cart()])->render()] + cart()->summary(), $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success' : 'error', $msg);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer', 'variation_id' => 'nullable|integer', 'qty' => 'nullable|integer|min:1|max:99']);
        [$ok, $msg] = cart()->add($data['product_id'], $data['qty'] ?? 1, $data['variation_id'] ?? null);
        if ($ok && $request->boolean('buy_now')) return $request->expectsJson() ? response()->json(['redirect' => route('checkout')]) : redirect()->route('checkout');

        return $this->respond($request, $ok, $msg);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['key' => 'required|string', 'qty' => 'required|integer|min:0|max:99']);
        cart()->update($data['key'], $data['qty']);

        return $this->respond($request, true, 'Bag updated.');
    }

    public function remove(Request $request)
    {
        cart()->remove((string) $request->input('key'));

        return $this->respond($request, true, 'Item removed.');
    }

    public function coupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $coupon = Coupon::whereRaw('UPPER(code) = ?', [$code])->first();
        $error = ! $coupon ? 'Coupon “'.$code.'” does not exist.' : $coupon->validateFor(cart()->subtotal());
        if (! $error) session(['coupon' => $coupon->code]);

        return $this->respond($request, ! $error, $error ?: 'Coupon applied successfully!');
    }

    public function removeCoupon(Request $request)
    {
        session()->forget('coupon');

        return $this->respond($request, true, 'Coupon removed.');
    }
}
