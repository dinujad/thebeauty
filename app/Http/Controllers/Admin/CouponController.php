<?php

namespace App\Http\Controllers\Admin;

use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends AdminController
{
    public function index() { return view('admin.coupons.index', ['coupons' => Coupon::latest()->paginate(30)]); }
    public function create() { return view('admin.coupons.form', ['coupon' => new Coupon(['is_active' => true, 'type' => 'percent'])]); }
    public function edit(Coupon $coupon) { return view('admin.coupons.form', compact('coupon')); }

    public function store(Request $request)
    {
        $this->save($request, new Coupon());

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function update(Request $request, Coupon $coupon)
    {
        $this->save($request, $coupon);

        return back()->with('success', 'Coupon updated.');
    }

    private function save(Request $request, Coupon $coupon): void
    {
        $data = $request->validate([
            'code' => 'required|alpha_dash|max:50|unique:coupons,code'.($coupon->id ? ','.$coupon->id : ''),
            'type' => 'required|in:percent,fixed,free_shipping', 'amount' => 'nullable|numeric|min:0',
            'min_spend' => 'nullable|numeric|min:0', 'usage_limit' => 'nullable|integer|min:1', 'expires_at' => 'nullable|date',
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['amount'] = (float) ($data['amount'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $coupon->fill($data)->save();
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }
}
