<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialController extends AdminController
{
    public function index() { return view('admin.testimonials.index', ['testimonials' => Testimonial::latest()->get()]); }
    public function create() { return view('admin.testimonials.form', ['testimonial' => new Testimonial(['is_active' => true, 'rating' => 5])]); }
    public function edit(Testimonial $testimonial) { return view('admin.testimonials.form', compact('testimonial')); }

    public function store(Request $request)
    {
        $this->save($request, new Testimonial());

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimonial saved.');
    }

    public function update(Request $request, Testimonial $testimonial)
    {
        $this->save($request, $testimonial);

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimonial updated.');
    }

    private function save(Request $request, Testimonial $t): void
    {
        $data = $request->validate(['name' => 'required|max:100', 'location' => 'nullable|max:100', 'body' => 'required', 'rating' => 'required|integer|min:1|max:5']);
        $t->fill($data + ['is_active' => $request->boolean('is_active')])->save();
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'Deleted.');
    }
}
