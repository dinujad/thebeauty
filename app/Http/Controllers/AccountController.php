<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index()
    {
        seo()->title('My Account')->noindex();

        return view('account.index', ['user' => auth()->user(), 'orders' => auth()->user()->orders()->withCount('items')->paginate(10)]);
    }

    public function order(string $number)
    {
        $order = auth()->user()->orders()->with('items')->where('number', $number)->firstOrFail();
        seo()->title('Order #'.$order->number)->noindex();

        return view('account.order', compact('order'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255', 'city' => 'nullable|string|max:80', 'postcode' => 'nullable|string|max:20',
            'password' => 'nullable|confirmed|min:8',
        ]);
        if (empty($data['password'])) unset($data['password']);
        auth()->user()->update($data);

        return back()->with('success', 'Profile updated.');
    }
}
