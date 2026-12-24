<?php

namespace App\Http\Controllers\Admin;

use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RedirectController extends AdminController
{
    public function index() { return view('admin.redirects.index', ['redirects' => Redirect::latest()->paginate(50)]); }
    public function create() { return view('admin.redirects.form', ['redirect' => new Redirect(['status_code' => 301])]); }
    public function edit(Redirect $redirect) { return view('admin.redirects.form', compact('redirect')); }

    public function store(Request $request)
    {
        $this->save($request, new Redirect());

        return redirect()->route('admin.redirects.index')->with('success', 'Redirect saved.');
    }

    public function update(Request $request, Redirect $redirect)
    {
        $this->save($request, $redirect);

        return redirect()->route('admin.redirects.index')->with('success', 'Redirect updated.');
    }

    private function save(Request $request, Redirect $redirect): void
    {
        $data = $request->validate(['from_path' => 'required|string|max:255', 'to_path' => 'required|string|max:255', 'status_code' => 'required|in:301,302,307,308']);
        $data['from_path'] = Redirect::normalize($data['from_path']);
        if (! str_starts_with($data['to_path'], 'http')) $data['to_path'] = Redirect::normalize($data['to_path']);
        validator($data, ['from_path' => 'unique:redirects,from_path'.($redirect->id ? ','.$redirect->id : '')])->validate();
        $redirect->fill($data)->save();
        Cache::forget('seo_redirects');
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();
        Cache::forget('seo_redirects');

        return back()->with('success', 'Redirect deleted.');
    }
}
