<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->paginate(30);
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/'],
        ]);
        $data['is_system'] = $request->boolean('is_system');
        Category::create($data);
        return redirect()->route('admin.categories.index')->with('success', __('messages.saved_done'));
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:60'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/'],
        ]);
        $data['is_system'] = $request->boolean('is_system');
        $category->update($data);
        return redirect()->route('admin.categories.index')->with('success', __('messages.saved_done'));
    }

    public function destroy(Category $category)
    {
        // Bills need their category; the database refuses, as a 500 page.
        if ($category->bills()->exists()) {
            return redirect()->route('admin.categories.index')->with('error', __('messages.category_in_use'));
        }

        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', __('messages.deleted_done'));
    }
}
