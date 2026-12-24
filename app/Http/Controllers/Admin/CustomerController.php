<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends AdminController
{
    public function index(Request $request)
    {
        $q = User::where('is_admin', false)->withCount('orders')->withSum('orders', 'total')->latest();
        if ($s = $request->input('s')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }

        return view('admin.customers.index', ['customers' => $q->paginate(30)->withQueryString()]);
    }

    public function subscribers()
    {
        return view('admin.customers.subscribers', ['subscribers' => Subscriber::latest()->paginate(50)]);
    }

    public function exportSubscribers()
    {
        return response()->streamDownload(function () {
            echo "email,subscribed_at\n";
            foreach (Subscriber::orderBy('id')->cursor() as $s) {
                echo $s->email.','.$s->created_at."\n";
            }
        }, 'subscribers.csv', ['Content-Type' => 'text/csv']);
    }
}
