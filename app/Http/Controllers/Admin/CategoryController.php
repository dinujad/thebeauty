<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Support\Uploader;
use Illuminate\Http\Request;

class CategoryController extends AdminController
{
    public function index()
    {
        return view('admin.categories.index', ['categories' => Category::tree(), 'counts' => Category::withCount('products')->pluck('products_count', 'id')]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'show_in_menu' => true, 'robots_index' => true, 'robots_follow' => true]), 'parents' => Category::tree()]);
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => collect(Category::tree())->reject(fn ($c) => in_array($c->id, $category->descendantIds()))]);
    }

    public function store(Request $request)
    {
        $c = $this->save($request, new Category());

        return redirect()->route('admin.categories.edit', $c)->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category)
    {
        $old = $category->url;
        $this->save($request, $category);
        $this->trackSlugChange($old, $category->url);

        return back()->with('success', 'Category updated.');
    }

    private function save(Request $request, Category $category): Category
    {
        $request->validate(['name' => 'required|max:255', 'parent_id' => 'nullable|exists:categories,id', 'image_file' => 'nullable|image|max:4096'] + $this->seoRules());
        $data = $request->only(['name', 'parent_id', 'description', 'sort_order']) + $this->seoData($request, $category, 'categories');
        $data['slug'] = $this->uniqueSlug(Category::class, $request->slug, $request->name, $category->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        foreach (['is_active', 'show_in_menu', 'is_featured'] as $b) $data[$b] = $request->boolean($b);
        if ($request->hasFile('image_file')) {
            Uploader::delete($category->image);
            $data['image'] = Uploader::store($request->file('image_file'), 'categories', $request->name);
        }
        $category->fill($data)->save();
        $this->flushFrontCache();

        return $category;
    }

    public function destroy(Category $category)
    {
        Uploader::delete($category->image);
        $category->delete();
        $this->flushFrontCache();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }
}
