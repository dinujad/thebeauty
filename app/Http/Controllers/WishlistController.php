<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index()
    {
        seo()->title('My Wishlist')->noindex();
        $products = Product::published()->with(['brand', 'images', 'variations'])->whereIn('id', wishlist()->ids())->get();

        return view('wishlist', compact('products'));
    }

    public function toggle(Request $request)
    {
        $id = (int) $request->input('product_id');
        abort_unless(Product::whereKey($id)->exists(), 404);
        $added = wishlist()->toggle($id);

        return $request->expectsJson()
            ? response()->json(['added' => $added, 'count' => count(wishlist()->ids())])
            : back()->with('success', $added ? 'Added to wishlist.' : 'Removed from wishlist.');
    }
}
