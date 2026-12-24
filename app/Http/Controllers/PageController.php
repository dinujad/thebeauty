<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Subscriber;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        seo()->fromModel($page, $page->content)->canonical($page->canonical_url ?: $page->url)
            ->crumb('Home', url('/'))->crumb($page->title, $page->url);

        return view('page', compact('page'));
    }

    public function contact()
    {
        seo()->title('Contact Us')->description('Get in touch with '.setting('site_name').' – call, WhatsApp or email our beauty advisors.')
            ->canonical(route('contact'))->crumb('Home', url('/'))->crumb('Contact', route('contact'));

        return view('contact');
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:150']);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])]);
        $msg = 'You are subscribed! Watch your inbox for glow-worthy offers ✨';

        return $request->expectsJson() ? response()->json(['message' => $msg]) : back()->with('success', $msg);
    }
}
