<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends AdminController
{
    public function index() { return view('admin.pages.index', ['pages' => Page::orderBy('title')->get()]); }
    public function create() { return view('admin.pages.form', ['page' => new Page(['is_active' => true, 'show_in_footer' => true, 'robots_index' => true, 'robots_follow' => true])]); }
    public function edit(Page $page) { return view('admin.pages.form', compact('page')); }

    public function store(Request $request)
    {
        $p = $this->save($request, new Page());

        return redirect()->route('admin.pages.edit', $p)->with('success', 'Page created.');
    }

    public function update(Request $request, Page $page)
    {
        $old = $page->url;
        $this->save($request, $page);
        $this->trackSlugChange($old, $page->url);

        return back()->with('success', 'Page updated.');
    }

    private function save(Request $request, Page $page): Page
    {
        $request->validate(['title' => 'required|max:255', 'content' => 'nullable|string'] + $this->seoRules());
        $data = $request->only(['title', 'content']) + $this->seoData($request, $page);
        $data['slug'] = $this->uniqueSlug(Page::class, $request->slug, $request->title, $page->id);
        $data['is_active'] = $request->boolean('is_active');
        $data['show_in_footer'] = $request->boolean('show_in_footer');
        $page->fill($data)->save();
        $this->flushFrontCache();

        return $page;
    }

    public function destroy(Page $page)
    {
        $page->delete();
        $this->flushFrontCache();

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }
}
