<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\BrandMember;
use App\Models\Page;
use App\Services\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * Pages and collections of pages. An artist sees and edits only the pages the
 * owner gave them, and only their content.
 */
class PageController extends AdminController
{
    public function __construct(private readonly RichText $text) {}

    public function index(Request $request, Brand $brand): Response
    {
        $manages = $request->user()->can('manage', $brand);
        $pages = $brand->pages()->with(['parent', 'editor'])
            ->when(! $manages, fn (Builder $query) => $query->where('editor_user_id', $request->user()->id))->get();

        return $this->render('Pages', $brand, [
            'pages' => $pages->map(fn (Page $page): array => [
                ...$page->only(['id', 'title', 'parent_id', 'is_published', 'in_menu']),
                'path' => $page->path(),
                'editor' => $page->editor?->name,
            ]),
        ]);
    }

    public function create(Request $request, Brand $brand): Response
    {
        return $this->editor($request, $brand, null);
    }

    public function edit(Request $request, Brand $brand, Page $page): Response
    {
        Gate::authorize('update', $page);

        return $this->editor($request, $brand, $page);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $page = $brand->pages()->create([...$this->content($request, $brand), ...$this->settings($request, $brand, null)]);

        return redirect()->route('admin.pages.edit', [$brand, $page])->with('status', 'Page created.');
    }

    public function update(Request $request, Brand $brand, Page $page): RedirectResponse
    {
        Gate::authorize('update', $page);
        $page->update([
            ...$this->content($request, $brand),
            ...($request->user()->can('manage', $brand) ? $this->settings($request, $brand, $page) : []),
        ]);

        return back()->with('status', 'Page saved.');
    }

    public function destroy(Brand $brand, Page $page): RedirectResponse
    {
        if ($page->children()->exists()) {
            throw ValidationException::withMessages(['page' => 'Move or delete the pages inside this one first.']);
        }

        $page->delete();

        return redirect()->route('admin.pages.index', $brand)->with('status', 'Page deleted.');
    }

    private function editor(Request $request, Brand $brand, ?Page $page): Response
    {
        $manages = $request->user()->can('manage', $brand);

        return $this->render('PageEditor', $brand, [
            'page' => $page === null ? null : [
                ...$page->only(['id', 'title', 'summary', 'body']),
                ...($manages ? $page->only(['slug', 'parent_id', 'editor_user_id', 'form_id', 'seo_title', 'seo_description', 'is_published', 'in_menu', 'position']) : []),
                'path' => $page->path(),
                'cover' => $this->picked($page->cover),
            ],
            'settings' => ! $manages ? null : [
                // Collections hold pages, not other collections.
                'parents' => $page?->children()->exists() ? [] : $brand->pages()->whereNull('parent_id')->whereKeyNot($page?->id)->get(['id', 'title'])->map->only(['id', 'title']),
                'editors' => $brand->members()->active()->where('role', BrandRole::Contributor)->with('user')->get()->map(fn (BrandMember $member): array => ['id' => $member->user_id, 'name' => $member->user->name]),
                'forms' => $this->formOptions($brand),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function content(Request $request, Brand $brand): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:400000'],
            'cover_id' => ['nullable', $this->ownImage($brand)],
        ]);

        return [...$data, 'cover_id' => $data['cover_id'] ?? null, 'summary' => $data['summary'] ?? null, 'body' => $this->text->clean($data['body'] ?? null)];
    }

    /** @return array<string, mixed> */
    private function settings(Request $request, Brand $brand, ?Page $page): array
    {
        $data = $request->validate([
            'slug' => $this->slugRule(),
            'parent_id' => ['nullable', 'integer'],
            'editor_user_id' => ['nullable', 'integer'],
            'form_id' => ['nullable', 'integer'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $parent = isset($data['parent_id']) ? $brand->pages()->whereNull('parent_id')->whereKeyNot($page?->id)->findOrFail($data['parent_id']) : null;

        if ($parent !== null && $page?->children()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'A page that has pages inside cannot be moved into another one.']);
        }

        $slug = $data['slug'] ?? $page->slug ?? (Str::limit(Str::slug($request->string('title')), 90, '') ?: 'page-'.Str::lower(Str::random(5)));

        if (($parent === null && in_array($slug, Page::RESERVED, true)) || $brand->pages()->where('parent_id', $parent?->id)->where('slug', $slug)->whereKeyNot($page?->id)->exists()) {
            throw ValidationException::withMessages(['slug' => "The address “{$slug}” is already used. Choose another one."]);
        }

        return [
            'slug' => $slug,
            'parent_id' => $parent?->id,
            'editor_user_id' => isset($data['editor_user_id']) ? $brand->members()->active()->where('user_id', $data['editor_user_id'])->firstOrFail()->user_id : null,
            'form_id' => isset($data['form_id']) ? $brand->forms()->findOrFail($data['form_id'])->id : null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'position' => $request->integer('position'),
            'is_published' => $request->boolean('is_published'),
            'in_menu' => $request->boolean('in_menu'),
        ];
    }
}
