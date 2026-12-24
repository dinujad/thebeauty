<?php

namespace App\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class DashboardController extends AdminController
{
    public function index()
    {
        $paid = fn () => Order::whereNotIn('status', ['cancelled', 'refunded']);
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d)->toDateString());
        $sales = $paid()->where('created_at', '>=', now()->subDays(14)->startOfDay())->get(['total', 'created_at'])
            ->groupBy(fn ($o) => $o->created_at->toDateString())->map->sum('total');

        return view('admin.dashboard', [
            'stats' => [
                'revenue' => $paid()->sum('total'),
                'month' => $paid()->where('created_at', '>=', now()->startOfMonth())->sum('total'),
                'orders' => Order::count(),
                'pending' => Order::whereIn('status', ['pending', 'processing'])->count(),
                'products' => Product::count(),
                'customers' => User::where('is_admin', false)->count(),
                'avgSeo' => (int) Product::avg('seo_score'),
            ],
            'chart' => $days->map(fn ($d) => ['day' => \Carbon\Carbon::parse($d)->format('d M'), 'total' => (float) ($sales[$d] ?? 0)]),
            'recentOrders' => Order::latest()->take(8)->get(),
            'lowStock' => Product::where('manage_stock', true)->where('type', 'simple')->where('stock_quantity', '<=', (int) setting('low_stock_threshold', 5))->orderBy('stock_quantity')->take(8)->get(),
            'topProducts' => Product::orderByDesc('total_sales')->take(5)->get(),
            'pendingReviews' => Review::where('is_approved', false)->count(),
            'poorSeo' => Product::where('seo_score', '<', 50)->count(),
        ]);
    }
}
