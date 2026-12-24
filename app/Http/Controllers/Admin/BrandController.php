<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Support\Uploader;
use Illuminate\Http\Request;

class BrandController extends AdminController
{
    public function index() { return view('admin.brands.index', ['brands' => Brand::withCount('products')->orderBy('name')->paginate(30)]); }
    public function create() { return view('admin.brands.form', ['brand' => new Brand(['is_active' => true, 'robots_index' => true, 'robots_follow' => true])]); }
    public function edit(Brand $brand) { return view('admin.brands.form', compact('brand')); }

    public function store(Request $request)
    {
        $b = $this->save($request, new Brand());

        return redirect()->route('admin.brands.edit', $b)->with('success', 'Brand created.');
    }

    public function update(Request $request, Brand $brand)
    {
        $old = $brand->url;
        $this->save($request, $brand);
        $this->trackSlugChange($old, $brand->url);

        return back()->with('success', 'Brand updated.');
    }

    private function save(Request $request, Brand $brand): Brand
    {
        $request->validate(['name' => 'required|max:255', 'logo_file' => 'nullable|image|max:4096'] + $this->seoRules());
        $data = $request->only(['name', 'description']) + $this->seoData($request, $brand, 'brands');
        $data['slug'] = $this->uniqueSlug(Brand::class, $request->slug, $request->name, $brand->id);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        if ($request->hasFile('logo_file')) {
            Uploader::delete($brand->logo);
            $data['logo'] = Uploader::store($request->file('logo_file'), 'brands', $request->name.'-logo');
        }
        $brand->fill($data)->save();

        return $brand;
    }

    public function destroy(Brand $brand)
    {
        Uploader::delete($brand->logo);
        $brand->delete();

        return redirect()->route('admin.brands.index')->with('success', 'Brand deleted.');
    }
}
