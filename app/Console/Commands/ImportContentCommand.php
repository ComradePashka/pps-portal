<?php

namespace App\Console\Commands;

use App\Actions\ImportContent;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Signature('brand:import {brand : Brand slug} {folder : Folder with products.csv, pages.csv and their files} {--owner= : Email of the Brand\'s owner, who is credited for the images} {--update : Also change products and pages that exist} {--check : Only check the files and count}')]
#[Description('Load products and pages of a Brand from a folder')]
class ImportContentCommand extends Command
{
    public function handle(ImportContent $import): int
    {
        $brand = Brand::query()->firstWhere('slug', $this->argument('brand'));
        $owner = User::query()->firstWhere('email', Str::lower((string) $this->option('owner')));

        if ($brand === null || $owner === null || ! $brand->organization->isOwnedBy($owner)) {
            $this->components->error('Pass the slug of an existing Brand, and --owner with the email of one of its owners.');

            return self::FAILURE;
        }

        try {
            $counts = $import->handle($brand, $owner, $this->argument('folder'), (bool) $this->option('update'), (bool) $this->option('check'));
        } catch (ValidationException $e) {
            $this->components->error('Nothing was saved. Please correct:');
            $this->components->bulletList($e->validator->errors()->all());

            return self::FAILURE;
        }

        $this->components->info($this->option('check') ? 'The files are fine. An import would give:' : 'Done:');
        $this->components->bulletList(array_map(fn (string $what, int $count): string => "{$count} {$what}", array_keys($counts), $counts));

        return self::SUCCESS;
    }
}
