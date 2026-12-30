<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Models\Service;
use App\Services\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class ServiceController extends AdminController
{
    public function __construct(private readonly RichText $text) {}

    public function index(Brand $brand): Response
    {
        return $this->render('Services', $brand, [
            'services' => $brand->services()->with('form')->get()->map(fn (Service $service): array => [
                ...$service->only(['id', 'name', 'is_published']),
                'form' => $service->form?->name,
            ]),
        ]);
    }

    public function create(Brand $brand): Response
    {
        return $this->render('ServiceEditor', $brand, ['service' => null, 'forms' => $this->formOptions($brand)]);
    }

    public function edit(Brand $brand, Service $service): Response
    {
        return $this->render('ServiceEditor', $brand, [
            'service' => [
                ...$service->only(['id', 'name', 'slug', 'description', 'body', 'price_note', 'contacts', 'form_id', 'is_published', 'position']),
                'path' => $service->path(),
                'cover' => $this->picked($service->cover),
            ],
            'forms' => $this->formOptions($brand),
        ]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $service = $brand->services()->create($this->validated($request, $brand, null));

        return redirect()->route('admin.services.edit', [$brand, $service])->with('status', 'Service created.');
    }

    public function update(Request $request, Brand $brand, Service $service): RedirectResponse
    {
        $service->update($this->validated($request, $brand, $service));

        return back()->with('status', 'Service saved.');
    }

    public function destroy(Brand $brand, Service $service): RedirectResponse
    {
        $service->delete();

        return redirect()->route('admin.services.index', $brand)->with('status', 'Service deleted. Requests about it are kept.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Brand $brand, ?Service $service): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('services')->where('brand_id', $brand->id)->ignore($service)],
            'slug' => $this->slugRule(),
            'description' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:400000'],
            'price_note' => ['nullable', 'string', 'max:255'],
            'contacts' => ['nullable', 'string', 'max:500'],
            'form_id' => ['nullable', 'integer'],
            'cover_id' => ['nullable', $this->ownImage($brand)],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        return [
            ...$data,
            'slug' => Service::freeSlug($brand, $data['slug'] ?? $service->slug ?? $data['name'], 'service', $service?->id),
            'body' => $this->text->clean($data['body'] ?? null),
            'form_id' => isset($data['form_id']) ? $brand->forms()->findOrFail($data['form_id'])->id : null,
            'cover_id' => $data['cover_id'] ?? null,
            'position' => $request->integer('position'),
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
