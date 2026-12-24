<?php

namespace App\Http\Controllers\Admin;

use App\Models\Post;
use App\Support\Uploader;
use Illuminate\Http\Request;

class PostController extends AdminController
{
    public function index() { return view('admin.posts.index', ['posts' => Post::latest()->paginate(20)]); }
    public function create() { return view('admin.posts.form', ['post' => new Post(['is_active' => true, 'robots_index' => true, 'robots_follow' => true, 'published_at' => now()])]); }
    public function edit(Post $post) { return view('admin.posts.form', compact('post')); }

    public function store(Request $request)
    {
        $p = $this->save($request, new Post());

        return redirect()->route('admin.posts.edit', $p)->with('success', 'Post published.');
    }

    public function update(Request $request, Post $post)
    {
        $old = $post->url;
        $this->save($request, $post);
        $this->trackSlugChange($old, $post->url);

        return back()->with('success', 'Post updated.');
    }

    private function save(Request $request, Post $post): Post
    {
        $request->validate(['title' => 'required|max:255', 'image_file' => 'nullable|image|max:5120', 'published_at' => 'nullable|date'] + $this->seoRules());
        $data = $request->only(['title', 'excerpt', 'content', 'author', 'published_at', 'image_alt']) + $this->seoData($request, $post, 'blog');
        $data['slug'] = $this->uniqueSlug(Post::class, $request->slug, $request->title, $post->id);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('image_file')) {
            Uploader::delete($post->image);
            $data['image'] = Uploader::store($request->file('image_file'), 'blog', $request->title);
        }
        $post->fill($data)->save();

        return $post;
    }

    public function destroy(Post $post)
    {
        Uploader::delete($post->image);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Post deleted.');
    }
}
