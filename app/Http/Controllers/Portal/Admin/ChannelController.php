<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\PostStatus;
use App\Jobs\PublishPost;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\DistributionChannel;
use App\Models\DistributionPost;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Services\Distribution\ChannelRules;
use App\Services\Distribution\PublishingFailed;
use App\Services\Distribution\ShareContent;
use App\Services\Distribution\SocialNetworks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * Social accounts, which content goes where, and the history of posts.
 */
class ChannelController extends AdminController
{
    public function __construct(private readonly SocialNetworks $networks) {}

    public function index(Brand $brand): Response
    {
        return $this->render('Channels', $brand, [
            'networks' => $this->networks->options(),
            'channels' => $this->channels($brand),
            'sections' => array_map(fn (string $type): array => ['type' => $type, 'channelIds' => $brand->section_channels[$type] ?? null], array_keys(ShareContent::TYPES)),
            'collections' => [
                ...$brand->galleries->map(fn (Gallery $gallery): array => ['type' => 'gallery', ...$gallery->only(['id', 'title']), 'channelIds' => $gallery->channel_ids]),
                ...$brand->pages()->whereNull('parent_id')->get()->map(fn (Page $page): array => ['type' => 'page', ...$page->only(['id', 'title']), 'channelIds' => $page->channel_ids]),
            ],
        ]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $network = $request->validate(['network' => ['required', Rule::in(array_keys(SocialNetworks::ALL))]])['network'];
        $brand->channels()->create(['network' => $network, ...$this->validated($request, $network, null)]);

        return back()->with('status', 'Account added. Press “Check” to test it.');
    }

    public function update(Request $request, Brand $brand, DistributionChannel $channel): RedirectResponse
    {
        $channel->update($this->validated($request, $channel->network, $channel));

        return back()->with('status', 'Account saved.');
    }

    public function destroy(Brand $brand, DistributionChannel $channel): RedirectResponse
    {
        $channel->delete();

        return back()->with('status', 'Account removed. Existing posts stay on the network.');
    }

    public function check(Brand $brand, DistributionChannel $channel): RedirectResponse
    {
        try {
            $name = $this->networks->get($channel->network)->check($channel->credentials);
        } catch (PublishingFailed $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Connected to “{$name}”.");
    }

    /**
     * Choose channels for a section, a gallery or a page collection. Without
     * "custom", the level above decides.
     */
    public function rules(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ShareContent::TYPES))],
            'id' => ['nullable', 'integer'],
            'channels' => ['array'],
            'channels.*' => ['integer', Rule::in($brand->channels->pluck('id'))],
        ]);
        $ids = $request->boolean('custom') ? array_map(intval(...), $data['channels'] ?? []) : null;

        if (isset($data['id'])) {
            abort_unless(in_array($data['type'], ['gallery', 'page'], true), 404);
            ($data['type'] === 'gallery' ? $brand->galleries() : $brand->pages()->whereNull('parent_id'))->findOrFail($data['id'])->update(['channel_ids' => $ids]);
        } else {
            $brand->update(['section_channels' => array_filter([...($brand->section_channels ?? []), $data['type'] => $ids], fn (?array $value): bool => $value !== null)]);
        }

        return back()->with('status', 'Saved.');
    }

    public function compose(Brand $brand, string $type, int $id): Response
    {
        $item = $this->find($brand, $type, $id);
        $content = ShareContent::from($item);

        return $this->render('Share', $brand, [
            'item' => [
                'type' => $type,
                'id' => $id,
                'title' => $content->title,
                'url' => $content->url,
                'images' => array_column($content->jpegs(), 'url'),
                'public' => ShareContent::isPublic($item),
            ],
            'channels' => $this->channels($brand),
            'selected' => ChannelRules::for($item),
            'posts' => $brand->posts()->whereMorphedTo('shareable', $item)->latest('id')->limit(20)->get()->map(fn (DistributionPost $post): array => $this->post($post)),
        ]);
    }

    public function share(Request $request, Brand $brand, string $type, int $id): RedirectResponse
    {
        $item = $this->find($brand, $type, $id);
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:5000'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['integer', 'distinct', Rule::in($brand->channels->pluck('id'))],
        ], ['channels.required' => 'Choose at least one account.']);

        if (! ShareContent::isPublic($item)) {
            return back()->with('error', 'Publish this on the site first.');
        }

        foreach ($brand->channels->whereIn('id', $data['channels']) as $channel) {
            $post = $brand->posts()->create([
                'channel_id' => $channel->id,
                'channel_name' => $channel->name,
                'created_by_user_id' => $request->user()->id,
                'shareable_type' => $item->getMorphClass(),
                'shareable_id' => $item->getKey(),
                'title' => ShareContent::titleOf($item),
                'text' => $data['text'] ?? null,
                'status' => PostStatus::Queued,
            ]);
            PublishPost::dispatch($post->id);
        }

        return redirect()->route('admin.posts.index', $brand)->with('status', 'Added to the publishing queue.');
    }

    public function posts(Brand $brand): Response
    {
        $posts = $brand->posts()->with('channel')->latest('id')->paginate(30);

        return $this->render('Posts', $brand, [
            'posts' => $posts->map(fn (DistributionPost $post): array => $this->post($post))->values(),
            'pages' => $this->pages($posts),
        ]);
    }

    public function retry(Brand $brand, DistributionPost $post): RedirectResponse
    {
        abort_unless($post->canRetry(), 409);
        // Two quick clicks must not publish twice.
        $queued = DistributionPost::query()->whereKey($post->id)->where('status', $post->status)->where('updated_at', $post->getRawOriginal('updated_at'))
            ->update(['status' => PostStatus::Queued, 'error' => null]);

        if ($queued === 1) {
            PublishPost::dispatch($post->id);
        }

        return back()->with('status', 'Added to the publishing queue again.');
    }

    private function find(Brand $brand, string $type, int $id): BrandMedia|Gallery|Page|Product|Service
    {
        return match ($type) {
            'image' => $brand->media()->published()->findOrFail($id),
            'gallery' => $brand->galleries()->findOrFail($id),
            'page' => $brand->pages()->findOrFail($id),
            'product' => $brand->products()->findOrFail($id),
            'service' => $brand->services()->findOrFail($id),
            default => abort(404),
        };
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $network, ?DistributionChannel $channel): array
    {
        $fields = array_keys($this->networks->get($network)->credentialFields());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Saved secrets are never sent to the browser; an empty field keeps them.
            ...array_fill_keys(array_map(fn (string $field): string => "credentials.{$field}", $fields), [$channel === null ? 'required' : 'nullable', 'string', 'max:2000', 'regex:/^[^\s\/?#]+$/']),
        ]);

        return [
            'name' => $data['name'],
            'credentials' => [...($channel->credentials ?? []), ...array_filter($data['credentials'] ?? [])],
            'is_default' => $request->boolean('is_default'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function channels(Brand $brand): array
    {
        return $brand->channels->map(fn (DistributionChannel $channel): array => [
            ...$channel->only(['id', 'network', 'name', 'is_default']),
            'label' => $this->networks->get($channel->network)->label(),
        ])->all();
    }

    /** @return array<string, mixed> */
    private function post(DistributionPost $post): array
    {
        return [
            ...$post->only(['id', 'title', 'channel_name', 'status', 'error', 'external_url', 'attempts']),
            'date' => ($post->published_at ?? $post->created_at)->toIso8601String(),
            'canRetry' => $post->canRetry(),
        ];
    }
}
