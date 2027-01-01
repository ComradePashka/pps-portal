<?php

namespace App\Console\Commands;

use App\Actions\ImportSetup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use JsonException;

#[Signature('portal:import {file : JSON setup file} {--check : Show what would be created without saving it}')]
#[Description('Create the Organizations, Brands and domains listed in a file')]
class ImportSetupCommand extends Command
{
    public function handle(ImportSetup $import): int
    {
        try {
            $setup = json_decode((string) @file_get_contents($this->argument('file')), true, flags: JSON_THROW_ON_ERROR);
            $created = $import->handle(is_array($setup) ? $setup : [], (bool) $this->option('check'));
        } catch (JsonException) {
            $this->components->error('The file cannot be read or is not valid JSON.');

            return self::FAILURE;
        } catch (ValidationException $e) {
            $this->components->error('Nothing was created.');
            $this->components->bulletList($e->validator->errors()->all());

            return self::FAILURE;
        }

        $this->components->info(match (true) {
            $created === [] => 'Everything in this file already exists.',
            (bool) $this->option('check') => 'This would be created:',
            default => 'Created:',
        });
        $this->components->bulletList($created);

        return self::SUCCESS;
    }
}
