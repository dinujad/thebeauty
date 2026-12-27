<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\KokoGateway;
use App\Support\MintpayGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public const DISTRICTS = ['Colombo', 'Gampaha', 'Kalutara', 'Kandy', 'Matale', 'Nuwara Eliya', 'Galle', 'Matara', 'Hambantota',
        'Jaffna', 'Kilinochchi', 'Mannar', 'Vavuniya', 'Mullaitivu', 'Batticaloa', 'Ampara', 'Trincomalee', 'Kurunegala',
        'Puttalam', 'Anuradhapura', 'Polonnaruwa', 'Badulla', 'Monaragala', 'Ratnapura', 'Kegalle'];

    public function index()
    {
        if (cart()->count() === 0) {
            return redirect()->route('cart');
        }
        seo()->title('Checkout')->noindex();

        return view('checkout.index', ['cart' => cart(), 'user' => auth()->user(), 'districts' => self::DISTRICTS, 'methods' => $this->methods()]);
    }

    private function methods(): array
    {
        return collect(Order::PAYMENT_METHODS)
            ->filter(fn ($l, $k) => setting('payment_'.$k.'_enabled', $k === 'card' ? '0' : '1') === '1')
            ->filter(fn ($l, $k) => $k !== 'koko' || KokoGateway::isConfigured())
            ->filter(fn ($l, $k) => $k !== 'mintpay' || MintpayGateway::isConfigured())
            ->all();
    }

    public function store(Request $request)
    {
        $cart = cart();
        if ($cart->count() === 0) {
            return redirect()->route('cart');
        }

        $data = $request->validate([
            'first_name' => 'required|string|max:80', 'last_name' => 'nullable|string|max:80',
            'email' => 'required|email|max:150', 'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9 +()-]{9,20}$/'],
            'address' => 'required|string|max:255', 'city' => 'required|string|max:80',
            'district' => 'nullable|string|max:80', 'postcode' => 'nullable|string|max:20', 'notes' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:'.implode(',', array_keys($this->methods())),
        ]);

        $order = DB::transaction(function () use ($cart, $data) {
            // Re-check stock inside the transaction.
            foreach ($cart->items() as $line) {
                if ($line->variation) {
                    $v = ProductVariation::lockForUpdate()->find($line->variation->id);
                    if ($v->stock_quantity !== null && $v->stock_status !== 'onbackorder' && $v->stock_quantity < $line->qty) {
                        abort(back()->with('error', $line->name.' ('.$line->options.') has only '.$v->stock_quantity.' left.')->withInput());
                    }
                } else {
                    $p = Product::lockForUpdate()->find($line->product->id);
                    if ($p->manage_stock && $p->backorders === 'no' && $p->stock_quantity < $line->qty) {
                        abort(back()->with('error', $line->name.' has only '.$p->stock_quantity.' left in stock.')->withInput());
                    }
                }
            }

            $coupon = $cart->coupon();
            $order = Order::create($data + [
                'number' => 'TB'.now()->format('ymd').strtoupper(Str::random(4)),
                'user_id' => auth()->id(),
                'status' => $data['payment_method'] === 'cod' ? 'processing' : 'pending',
                'subtotal' => $cart->subtotal(), 'discount' => $cart->discount(), 'shipping' => $cart->shipping(), 'total' => $cart->total(),
                'coupon_code' => $coupon?->code,
            ]);

            foreach ($cart->items() as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id, 'variation_id' => $line->variation?->id, 'name' => $line->name,
                    'sku' => $line->sku, 'options' => $line->options, 'image' => $line->image,
                    'price' => $line->price, 'quantity' => $line->qty, 'total' => $line->total,
                ]);
                if ($line->variation) {
                    if ($line->variation->stock_quantity !== null) {
                        $line->variation->decrement('stock_quantity', $line->qty);
                        if ($line->variation->fresh()->stock_quantity <= 0 && $line->variation->stock_status !== 'onbackorder') {
                            $line->variation->update(['stock_status' => 'outofstock']);
                        }
                    }
                } elseif ($line->product->manage_stock) {
                    $line->product->decrement('stock_quantity', $line->qty);
                    $fresh = $line->product->fresh();
                    if ($fresh->stock_quantity <= 0 && $fresh->backorders === 'no') {
                        $fresh->update(['stock_status' => 'outofstock']);
                    }
                }
                $line->product->increment('total_sales', $line->qty);
            }
            if ($coupon) {
                Coupon::whereKey($coupon->id)->increment('used_count');
            }

            return $order;
        });

        if ($u = auth()->user()) {
            $u->fill(array_filter(['phone' => $u->phone ?: $data['phone'], 'address' => $u->address ?: $data['address'], 'city' => $u->city ?: $data['city']]))->save();
        }
        $cart->clear();
        session(['last_order' => $order->number]);

        if (in_array($order->payment_method, ['koko', 'mintpay'], true)) {
            return redirect()->route($order->payment_method.'.pay', $order->number);
        }

        return redirect()->route('checkout.thanks', $order->number);
    }

    public function thanks(string $number)
    {
        $order = Order::with('items')->where('number', $number)->firstOrFail();
        abort_unless(session('last_order') === $number || (auth()->id() && auth()->id() === $order->user_id), 403);
        seo()->title('Thank you for your order')->noindex();

        return view('checkout.thanks', compact('order'));
    }
}
