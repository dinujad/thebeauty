<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use App\Support\Uploader;
use Illuminate\Http\Request;

class BannerController extends AdminController
{
    public function index()
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('position')->orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('admin.banners.form', ['banner' => new Banner(['is_active' => true, 'position' => 'hero', 'theme' => 'light'])]);
    }

    public function edit(Banner $banner)
    {
        return view('admin.banners.form', compact('banner'));
    }

    public function store(Request $request)
    {
        $this->save($request, new Banner);

        return redirect()->route('admin.banners.index')->with('success', 'Banner created.');
    }

    public function update(Request $request, Banner $banner)
    {
        $this->save($request, $banner);

        return back()->with('success', 'Banner updated.');
    }

    private function save(Request $request, Banner $banner): void
    {
        $request->validate([
            'position' => 'required|in:hero,promo,strip',
            'image_file' => ($banner->exists ? 'nullable' : 'required_without:image_url').'|nullable|image|max:6144',
            'mobile_image_file' => 'nullable|image|max:4096', 'image_url' => 'nullable|url',
        ]);
        $data = $request->only(['position', 'title', 'subtitle', 'eyebrow', 'button_text', 'link', 'theme', 'sort_order']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('image_file')) {
            Uploader::delete($banner->image);
            $data['image'] = Uploader::store($request->file('image_file'), 'banners', $request->title ?: 'banner');
        } elseif ($request->filled('image_url')) {
            $data['image'] = $request->image_url;
        }
        if ($request->hasFile('mobile_image_file')) {
            Uploader::delete($banner->mobile_image);
            $data['mobile_image'] = Uploader::store($request->file('mobile_image_file'), 'banners', ($request->title ?: 'banner').'-mobile');
        }
        $banner->fill($data)->save();
    }

    public function destroy(Banner $banner)
    {
        Uploader::delete($banner->image);
        Uploader::delete($banner->mobile_image);
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }
}
