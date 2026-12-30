<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Models\Gallery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class GalleryController extends AdminController
{
    public function index(Brand $brand): Response
    {
        return $this->render('Galleries', $brand, [
            'galleries' => $brand->galleries()->withCount('images')->with('cover.asset')->get()->map(fn (Gallery $gallery): array => [
                ...$gallery->only(['id', 'title', 'slug', 'description', 'seo_title', 'seo_description', 'is_published', 'position', 'images_count']),
                'path' => $gallery->path(),
                'cover' => $this->picked($gallery->cover),
            ]),
        ]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $data = $this->validated($request, $brand);
        $brand->galleries()->create([...$data, 'slug' => Gallery::freeSlug($brand, $data['slug'] ?? $data['title'], 'gallery')]);

        return back()->with('status', 'Gallery created. Add images to it under Images.');
    }

    public function update(Request $request, Brand $brand, Gallery $gallery): RedirectResponse
    {
        $data = $this->validated($request, $brand);
        $gallery->update([...$data, 'slug' => isset($data['slug']) ? Gallery::freeSlug($brand, $data['slug'], 'gallery', $gallery->id) : $gallery->slug]);

        return back()->with('status', 'Gallery saved.');
    }

    public function destroy(Brand $brand, Gallery $gallery): RedirectResponse
    {
        $gallery->delete();

        return back()->with('status', 'Gallery deleted. Its images are still there.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Brand $brand): array
    {
        return [
            ...$request->validate([
                'title' => ['required', 'string', 'max:255'],
                'slug' => $this->slugRule(),
                'description' => ['nullable', 'string', 'max:3000'],
                'seo_title' => ['nullable', 'string', 'max:255'],
                'seo_description' => ['nullable', 'string', 'max:320'],
                'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
                'cover_id' => ['nullable', $this->ownImage($brand)],
            ]),
            'position' => $request->integer('position'),
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
