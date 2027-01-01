<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\RichText;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Loads products.csv, pages.csv and their images from one folder. Everything is
 * checked before anything is saved. Products are recognised by SKU, pages by
 * address and images by their contents, so a folder can be loaded again.
 */
class ImportContent
{
    private const PRODUCT = [
        'sku' => ['required', 'string', 'max:64'],
        'name' => ['required', 'string', 'max:255'],
        'price' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'],
        'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        'category' => ['nullable', 'string', 'max:255'],
        'tags' => ['nullable', 'string', 'max:1000'],
        'description' => ['nullable', 'string', 'max:400000'],
        'images' => ['nullable', 'string'],
        'published' => ['nullable', 'in:yes,no'],
    ];

    private const PAGE = [
        'title' => ['required', 'string', 'max:255'],
        'slug' => ['required', 'string', 'max:90', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
        'parent' => ['nullable', 'string'],
        'summary' => ['nullable', 'string', 'max:500'],
        'file' => ['nullable', 'string'],
        'cover' => ['nullable', 'string'],
        'menu' => ['nullable', 'in:yes,no'],
        'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        'published' => ['nullable', 'in:yes,no'],
    ];

    /** @var list<string> */
    private array $problems = [];

    public function __construct(
        private readonly RichText $text,
        private readonly StoreMediaAsset $store,
        private readonly PublishMedia $publish,
    ) {}

    /**
     * @return array<string, int> what happened => how many
     */
    public function handle(Brand $brand, User $user, string $folder, bool $update = false, bool $dryRun = false): array
    {
        $folder = realpath($folder) ?: throw ValidationException::withMessages(['folder' => 'This folder does not exist.']);
        $this->problems = [];
        $products = $this->read($folder, 'products.csv', self::PRODUCT, 'sku');
        $pages = $this->read($folder, 'pages.csv', self::PAGE, null);

        if ($products === [] && $pages === [] && $this->problems === []) {
            $this->problems[] = 'The folder has no products.csv or pages.csv with rows.';
        }

        foreach ($products as $line => $row) {
            foreach ($this->names($row['images'] ?? null) as $name) {
                $this->checkImage($folder, $name, "products.csv, line {$line}");
            }
        }

        $this->checkPages($brand, $folder, $pages);

        if ($this->problems !== []) {
            throw ValidationException::withMessages(['import' => $this->problems]);
        }

        // Collections first, so that the pages inside find them.
        uasort($pages, fn (array $a, array $b): int => (int) isset($a['parent']) <=> (int) isset($b['parent']));
        $counts = [];

        foreach ($products as $row) {
            $existing = $brand->products()->firstWhere('sku', $row['sku']);
            $result = $existing === null ? 'created' : ($update ? 'updated' : 'skipped');
            $counts["products {$result}"] = ($counts["products {$result}"] ?? 0) + 1;

            if (! $dryRun && $result !== 'skipped') {
                $this->product($brand, $user, $folder, $row, $existing);
            }
        }

        foreach ($pages as $row) {
            $existing = $this->page($brand, $row);
            $result = $existing === null ? 'created' : ($update ? 'updated' : 'skipped');
            $counts["pages {$result}"] = ($counts["pages {$result}"] ?? 0) + 1;

            if (! $dryRun && $result !== 'skipped') {
                $this->savePage($brand, $user, $folder, $row, $existing);
            }
        }

        return $counts;
    }

    /**
     * Empty cells become null. Columns that the file does not have stay absent, so
     * an update leaves them alone.
     *
     * @param  array<string, list<string>>  $rules
     * @return array<int, array<string, string|null>> by line number
     */
    private function read(string $folder, string $name, array $rules, ?string $unique): array
    {
        $path = "{$folder}/{$name}";

        if (! is_file($path)) {
            return [];
        }

        $file = fopen($path, 'r');
        $first = preg_replace('/^\x{FEFF}/u', '', (string) fgets($file));
        // Spreadsheets in many countries save CSV with semicolons.
        $separator = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
        $columns = array_map(fn (?string $column): string => Str::lower(trim((string) $column)), str_getcsv(rtrim((string) $first), $separator, escape: ''));
        $unknown = array_diff($columns, array_keys($rules));

        if ($unknown !== []) {
            $this->problems[] = "{$name}: unknown column ".implode(', ', $unknown).'. Use '.implode(', ', array_keys($rules)).'.';

            return [];
        }

        $rows = [];
        $seen = [];

        for ($line = 2; ($cells = fgetcsv($file, null, $separator, escape: '')) !== false; $line++) {
            if ($cells === [null] || trim(implode('', $cells)) === '') {
                continue;
            }

            if (count($cells) !== count($columns)) {
                $this->problems[] = "{$name}, row {$line}: ".count($cells).' cells instead of '.count($columns).'.';

                continue;
            }

            $row = array_map(fn (?string $cell): ?string => trim((string) $cell) === '' ? null : trim((string) $cell), array_combine($columns, $cells));

            foreach (['published', 'menu'] as $flag) {
                if (isset($row[$flag])) {
                    $row[$flag] = Str::lower($row[$flag]);
                }
            }

            foreach (Validator::make($row, $rules)->errors()->all() as $message) {
                $this->problems[] = "{$name}, row {$line}: {$message}";
            }

            if ($unique !== null && isset($row[$unique]) && in_array($row[$unique], $seen, true)) {
                $this->problems[] = "{$name}, row {$line}: {$row[$unique]} appears twice.";
            }

            $seen[] = $unique === null ? null : ($row[$unique] ?? null);
            $rows[$line] = $row;
        }

        fclose($file);

        return $rows;
    }

    /**
     * @param  array<int, array<string, string|null>>  $pages
     */
    private function checkPages(Brand $brand, string $folder, array $pages): void
    {
        $tops = array_column(array_filter($pages, fn (array $row): bool => ! isset($row['parent'])), 'slug');
        $seen = [];

        foreach ($pages as $line => $row) {
            $where = "pages.csv, row {$line}";
            $address = ($row['parent'] ?? '').'/'.($row['slug'] ?? '');

            if (in_array($address, $seen, true)) {
                $this->problems[] = "{$where}: the address {$address} appears twice.";
            }

            $seen[] = $address;

            if (isset($row['parent'])) {
                if (! in_array($row['parent'], $tops, true) && $brand->pages()->whereNull('parent_id')->where('slug', $row['parent'])->doesntExist()) {
                    $this->problems[] = "{$where}: there is no top-level page {$row['parent']}.";
                }
            } elseif (in_array($row['slug'] ?? null, Page::RESERVED, true)) {
                $this->problems[] = "{$where}: the site itself uses the address {$row['slug']}.";
            }

            if (isset($row['file'])) {
                $file = $this->inside($folder, $row['file']);

                if ($file === null || ! in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['html', 'htm', 'md'], true) || filesize($file) > 400_000) {
                    $this->problems[] = "{$where}: {$row['file']} is not an HTML or Markdown file in this folder, up to 400 KB.";
                }
            }

            if (isset($row['cover'])) {
                $this->checkImage($folder, $row['cover'], $where);
            }
        }
    }

    private function checkImage(string $folder, string $name, string $where): void
    {
        $path = $this->inside($folder, $name);
        $size = $path === null ? false : @getimagesize($path);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || min($size[0], $size[1]) < 200 || max($size[0], $size[1]) > 12000 || filesize($path) > 20 * 1024 * 1024) {
            $this->problems[] = "{$where}: {$name} is not a JPEG, PNG or WebP image in this folder, from 200 pixels and up to 20 MB.";
        }
    }

    /** The real path, when the file is in the folder. */
    private function inside(string $folder, string $name): ?string
    {
        $path = realpath("{$folder}/{$name}");

        return $path !== false && is_file($path) && str_starts_with($path, $folder.DIRECTORY_SEPARATOR) ? $path : null;
    }

    /**
     * @return list<string>
     */
    private function names(?string $cell): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode('|', (string) $cell)))));
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function product(Brand $brand, User $user, string $folder, array $row, ?Product $product): void
    {
        $images = array_map(fn (string $name): int => $this->image($brand, $user, $folder, $name, $row['name'])->id, $this->names($row['images'] ?? null));

        DB::transaction(function () use ($brand, $row, $product, $images): void {
            $saved = $product ?? $brand->products()->make(['sku' => $row['sku'], 'slug' => Product::freeSlug($brand, $row['name'], 'product'), 'stock' => 1, 'is_published' => false]);
            $saved->fill(['name' => $row['name'], 'price_cents' => Money::cents($row['price'])]);

            if (isset($row['stock'])) {
                $saved->stock = (int) $row['stock'];
            }

            if (array_key_exists('description', $row)) {
                $saved->description = $this->text->clean($row['description']);
            }

            if (array_key_exists('category', $row)) {
                $saved->category_id = ProductCategory::named($brand, $row['category'])?->id;
            }

            if (isset($row['published'])) {
                $saved->is_published = $row['published'] === 'yes';
            }

            $saved->save();

            if (array_key_exists('images', $row)) {
                $saved->images()->sync(collect($images)->mapWithKeys(fn (int $id, int $position): array => [$id => ['position' => $position]]));
            }

            if (array_key_exists('tags', $row)) {
                $saved->syncTags($brand, $row['tags']);
            }
        });
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function page(Brand $brand, array $row): ?Page
    {
        return $brand->pages()->where('slug', $row['slug'])
            ->when(isset($row['parent']), fn ($query) => $query->whereRelation('parent', 'slug', $row['parent']), fn ($query) => $query->whereNull('parent_id'))
            ->first();
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function savePage(Brand $brand, User $user, string $folder, array $row, ?Page $page): void
    {
        $page ??= $brand->pages()->make([
            'slug' => $row['slug'],
            'parent_id' => isset($row['parent']) ? $brand->pages()->whereNull('parent_id')->where('slug', $row['parent'])->firstOrFail()->id : null,
            'position' => 0,
            'is_published' => false,
            'in_menu' => false,
        ]);
        $page->fill(['title' => $row['title'], ...Arr::only($row, ['summary'])]);

        if (isset($row['file'])) {
            $path = (string) $this->inside($folder, $row['file']);
            $contents = (string) file_get_contents($path);
            $page->body = $this->text->clean(str_ends_with(strtolower($path), '.md') ? Str::markdown($contents) : $contents);
        }

        if (isset($row['cover'])) {
            $page->cover_id = $this->image($brand, $user, $folder, $row['cover'], $row['title'])->id;
        }

        foreach (['menu' => 'in_menu', 'published' => 'is_published'] as $column => $attribute) {
            if (isset($row[$column])) {
                $page->{$attribute} = $row[$column] === 'yes';
            }
        }

        if (isset($row['position'])) {
            $page->position = (int) $row['position'];
        }

        $page->save();
    }

    /** Imported images stay out of the main gallery, like other product photos. */
    private function image(Brand $brand, User $user, string $folder, string $name, string $alt): BrandMedia
    {
        $path = (string) $this->inside($folder, $name);

        return $brand->media()->published()->whereRelation('asset', 'sha256', hash_file('sha256', $path))->first()
            ?? $this->publish->publish($user, $brand, $this->store->handle($user, $brand, new UploadedFile($path, basename($path), test: true), [
                'title' => $alt,
                'alt_text' => $alt,
                'credit_name' => $user->artistProfile->name ?? $user->name,
                'credit_role' => 'Artist',
            ]), ['title' => $alt, 'in_gallery' => false]);
    }
}
