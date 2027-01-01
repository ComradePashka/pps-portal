<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('user:superadmin {email : A verified user} {--revoke}')]
#[Description('Let a user manage all Organizations, or take that right away')]
class SuperadminCommand extends Command
{
    public function handle(): int
    {
        $user = User::query()->whereNotNull('email_verified_at')->firstWhere('email', Str::lower($this->argument('email')));

        if ($user === null) {
            $this->components->error('No verified user has this email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_superadmin' => ! $this->option('revoke')])->save();
        $this->components->info($user->is_superadmin ? "{$user->name} is now a superadmin." : "{$user->name} is no longer a superadmin.");

        return self::SUCCESS;
    }
}
