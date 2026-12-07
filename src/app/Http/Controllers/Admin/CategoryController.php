<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CategoryController extends Controller
{
    public function index(): InertiaResponse
    {
        $categories = Category::withCount('events')->orderBy('name_id')->paginate(10);

        return Inertia::render('Admin/Categories/Index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name_id' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Category::create([
            'slug' => Str::slug($validated['name_id']).'-'.Str::lower(Str::random(4)),
            'name_id' => $validated['name_id'],
            'name_en' => $validated['name_en'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', __('Kategori kegiatan berhasil ditambahkan.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name_id' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category->update($validated);

        return back()->with('success', __('Kategori kegiatan berhasil diperbarui.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->events()->exists()) {
            return back()->with('error', __('Kategori masih digunakan oleh kegiatan aktif.'));
        }

        $category->delete();

        return back()->with('success', __('Kategori kegiatan berhasil dihapus.'));
    }
}
