<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends AdminController
{
    public function index(Request $request)
    {
        $q = Review::with('product')->latest();
        if ($request->input('status') === 'pending') $q->where('is_approved', false);
        if ($request->input('status') === 'approved') $q->where('is_approved', true);

        return view('admin.reviews.index', ['reviews' => $q->paginate(30)->withQueryString()]);
    }

    public function update(Request $request, Review $review)
    {
        $review->update(['is_approved' => $request->boolean('is_approved')]);

        return back()->with('success', 'Review updated.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
