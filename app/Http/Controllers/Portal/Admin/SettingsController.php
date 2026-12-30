<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Rules\ContactLink;
use App\Services\BrandImages;
use App\Services\RichText;
use App\Support\BrandStyle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response;

/**
 * The Brand's texts, links, logo, colours and custom CSS.
 */
class SettingsController extends AdminController
{
    public function show(Brand $brand): Response
    {
        $disk = Storage::disk(config('portal.media.public_disk'));

        return $this->render('Settings', $brand, [
            'brand' => [
                ...$brand->only(['name', 'tagline', 'description', 'home_body', 'custom_css', 'notify_email']),
                'links' => $brand->links ?? [],
                'theme' => $brand->theme ?? [],
                'logo' => $brand->logo_path === null ? null : $disk->url($brand->logo_path),
                'favicon' => $brand->favicon_path === null ? null : $disk->url($brand->favicon_path),
            ],
            'colours' => BrandStyle::COLOURS,
        ]);
    }

    public function update(Request $request, Brand $brand, RichText $text): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'home_body' => ['nullable', 'string', 'max:400000'],
            'notify_email' => ['nullable', 'email', 'max:255'],
            'links' => ['nullable', 'array', 'max:20'],
            'links.*.label' => ['required', 'string', 'max:60'],
            'links.*.url' => ['required', new ContactLink, 'max:500'],
        ]);
        $brand->update([...$data, 'links' => array_values($data['links'] ?? []), 'home_body' => $text->clean($data['home_body'] ?? null)]);

        return back()->with('status', 'Saved.');
    }

    public function updateStyle(Request $request, Brand $brand, BrandImages $images): RedirectResponse
    {
        $image = ['nullable', 'file', 'mimetypes:image/png,image/jpeg,image/webp', 'max:5120', 'dimensions:min_width=16,min_height=16,max_width=6000,max_height=6000'];
        $data = $request->validate([
            'theme' => ['nullable', 'array:'.implode(',', array_keys(BrandStyle::COLOURS))],
            'theme.*' => ['nullable', 'string', 'regex:/^#[0-9a-f]{6}$/i'],
            'custom_css' => ['nullable', 'string', 'max:50000'],
            'logo' => $image,
            'favicon' => $image,
        ], ['theme.*.regex' => 'Write a colour like #c6ff3d.']);

        $brand->update(['theme' => array_filter($data['theme'] ?? []) ?: null, 'custom_css' => $data['custom_css'] ?? null]);

        foreach (['logo', 'favicon'] as $kind) {
            if ($request->hasFile($kind) || $request->boolean("remove_{$kind}")) {
                $images->replace($brand, $kind, $request->file($kind));
            }
        }

        return back()->with('status', 'Style saved.');
    }
}
