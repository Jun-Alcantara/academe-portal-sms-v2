<?php

namespace App\Console\Commands;

use App\Admission\ImportPsgc;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Loads the PSA's official list of places for the admission form's address.
 *
 * Run once on a new install, and again whenever the PSA publishes an
 * update. Download the PSGC publication (.xlsx) from the PSA's website, or
 * save its PSGC sheet as CSV, and pass the file.
 */
#[Signature('psgc:import {file : The PSA PSGC publication, as .xlsx or .csv}')]
#[Description("Replace the address list with the PSA's PSGC publication")]
class ImportPsgcCommand extends Command
{
    public function handle(ImportPsgc $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error("There is no file at {$path}.");

            return self::FAILURE;
        }

        try {
            $counts = $importer->import($path);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(['Level', 'Areas'], collect($counts)->map(fn ($count, $level) => [$level, $count])->values()->all());
        $this->info('The address list is up to date.');

        return self::SUCCESS;
    }
}
