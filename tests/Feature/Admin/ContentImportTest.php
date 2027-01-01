<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class ContentImportTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    private string $folder;

    private function folder(array $files): void
    {
        $this->folder = sys_get_temp_dir().'/import-'.getmypid().'-'.uniqid();
        File::ensureDirectoryExists($this->folder.'/images');
        // The file is deleted together with this variable.
        $image = UploadedFile::fake()->image('a.jpg', 400, 500);
        copy($image->getRealPath(), $this->folder.'/images/a.jpg');
        foreach ($files as $name => $contents) {
            file_put_contents("{$this->folder}/{$name}", $contents);
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function import(string $options = '')
    {
        return $this->artisan("brand:import jungle-fairies {$this->folder} --owner=owner@example.com {$options}");
    }

    public function test_products_and_pages_are_loaded_and_can_be_loaded_again(): void
    {
        $this->folder([
            'products.csv' => "\u{FEFF}sku;name;price;stock;category;tags;images;published\nMOON;Moon pendant;25.50;3;Pendants;glow, silver;images/a.jpg;yes\nSUN;Sun pendant;10;;pendants;;images/a.jpg;\n",
            'pages.csv' => "title,slug,parent,summary,file,cover,menu,published\nRobyn,robyn,fairies,\"Paints, sings\",robyn.md,images/a.jpg,,yes\nFairies,fairies,,,fairies.html,,yes,yes\n",
            'robyn.md' => "## About\n\n**Robyn** <script>x</script>",
            'fairies.html' => '<p>All of us</p>',
        ]);

        $this->import('--check')->expectsOutputToContain('2 products created')->assertSuccessful();
        $this->assertSame(0, $this->brand->products()->count() + $this->brand->media()->count());

        $this->import()->assertSuccessful();
        $moon = $this->brand->products()->firstWhere('sku', 'MOON');
        $this->assertSame([2550, 3, true, 'Pendants', ['glow', 'silver']], [$moon->price_cents, $moon->stock, $moon->is_published, $moon->category->name, $moon->tags->pluck('name')->all()]);
        $this->assertSame([1, false], [$this->brand->products()->firstWhere('sku', 'SUN')->stock, $this->brand->products()->firstWhere('sku', 'SUN')->is_published]);
        $this->assertSame(1, $this->brand->media()->count(), 'the same picture is stored once');
        $page = $this->props('/fairies/robyn');
        $this->assertStringContainsString('<strong>Robyn</strong>', $page['body']);
        $this->assertStringNotContainsString('<script', $page['body']);

        // A second run changes nothing, unless asked. Columns that are missing stay as they are.
        file_put_contents($this->folder.'/products.csv', "sku,name,price\nMOON,Moon pendant,30\n");
        $this->import()->expectsOutputToContain('1 products skipped')->assertSuccessful();
        $this->assertSame(2550, $moon->fresh()->price_cents);
        $this->import('--update')->assertSuccessful();
        $this->assertSame([3000, 3, 2], [$moon->fresh()->price_cents, $moon->fresh()->stock, $moon->tags()->count()]);
        $this->assertSame([2, 2, 1], [$this->brand->products()->count(), Page::query()->count(), $this->brand->media()->count()]);
    }

    public function test_one_mistake_stops_the_whole_import(): void
    {
        $this->folder([
            'products.csv' => "sku,name,price,images\nA,Good,5,\nB,Bad price,5.555,\nA,Twice,5,\nC,Outside,5,../../etc/passwd\n",
            'pages.csv' => "title,slug,parent,file\nShop,shop,,\nLost,lost,nowhere,\nSecret,secret,,/etc/passwd\n",
        ]);

        $this->import()
            ->expectsOutputToContain('row 3')->expectsOutputToContain('A appears twice')->expectsOutputToContain('passwd is not a JPEG')
            ->expectsOutputToContain('the site itself uses')->expectsOutputToContain('no top-level page nowhere')->expectsOutputToContain('not an HTML or Markdown')
            ->assertFailed();
        $this->assertSame(0, $this->brand->products()->count() + $this->brand->pages()->count());
    }

    public function test_only_an_owner_of_the_brand_can_be_named(): void
    {
        $this->folder([]);
        $this->artisan("brand:import jungle-fairies {$this->folder} --owner={$this->artist->email}")->assertFailed();
    }
}
