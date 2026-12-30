<?php

namespace App\Console\Commands;

use App\Actions\RegisterBrandDomain;
use App\Models\Brand;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('brand:register-domain {brand : Brand slug} {host : Independent hostname} {--primary}')]
#[Description('Register an independent Brand domain and its OIDC client')]
class RegisterBrandDomainCommand extends Command
{
    public function handle(RegisterBrandDomain $register): int
    {
        $brand = Brand::query()->where('slug', $this->argument('brand'))->firstOrFail();
        $domain = $register->handle($brand, $this->argument('host'), (bool) $this->option('primary'));

        $this->components->info("{$domain->url()} now signs in through ".config('app.url'));

        return self::SUCCESS;
    }
}
