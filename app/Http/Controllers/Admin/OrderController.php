<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Support\MintpayGateway;
use Illuminate\Http\Request;

class OrderController extends AdminController
{
    public function index(Request $request)
    {
        $q = Order::withCount('items')->latest();
        if ($s = $request->input('s')) {
            $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('email', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%")->orWhere('first_name', 'like', "%$s%"));
        }
        if ($st = $request->input('status')) {
            $q->where('status', $st);
        }

        return view('admin.orders.index', [
            'orders' => $q->paginate(25)->withQueryString(),
            'counts' => Order::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order, MintpayGateway $mintpay)
    {
        // Catches shoppers who paid but closed the page before returning to the shop.
        if ($order->payment_method === 'mintpay') {
            $mintpay->refresh($order);
        }
        $order->load('items.product');

        return view('admin.orders.show', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)),
            'payment_status' => 'required|in:unpaid,paid,refunded', 'admin_note' => 'nullable|string',
        ]);
        $order->update($data);

        return back()->with('success', 'Order updated.');
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted.');
    }
}
