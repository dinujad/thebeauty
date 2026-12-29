<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Applies 301/302 redirects managed from the admin (also auto-created on slug changes). */
class SeoRedirects
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && preg_match('#^/(vendor|app|resources|storage|product-category)(/|$)#', $request->getPathInfo())) {
            return response('Gone', 410);
        }
        if ($request->isMethod('GET')) {
            $host = $request->getHost();
            $pathInfo = $request->getPathInfo();
            if (str_starts_with($host, 'www.') || str_starts_with($pathInfo, '/public/') || $pathInfo === '/public') {
                $cleanPath = preg_replace('#^/public(?=/|$)#', '', $pathInfo) ?: '/';
                $qs = $request->getQueryString();
                return redirect()->to('https://thebeauty.lk'.$cleanPath.($qs ? '?'.$qs : ''), 301);
            }
        }
        if ($request->isMethod('GET') && ! $request->is('admin*')) {
            try {
                $map = Cache::rememberForever('seo_redirects', fn () => Redirect::pluck('id', 'from_path')->all());
            } catch (\Throwable) {
                $map = [];
            }
            $path = '/'.trim($request->getPathInfo(), '/');
            if (isset($map[$path]) && ($r = Redirect::find($map[$path]))) {
                $r->increment('hits');
                $to = str_starts_with($r->to_path, 'http') ? $r->to_path : url($r->to_path);
                $qs = $request->getQueryString();

                return redirect()->to($to.($qs ? '?'.$qs : ''), $r->status_code);
            }
        }

        return $next($request);
    }
}
