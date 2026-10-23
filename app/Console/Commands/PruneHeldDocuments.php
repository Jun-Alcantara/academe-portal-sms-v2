<?php

namespace App\Console\Commands;

use App\Models\ApplicationDocument;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes files parents uploaded on the admission form but never sent.
 *
 * A file is uploaded the moment it is chosen, so a parent who gives up
 * part-way leaves files behind. Those are minors' papers with no
 * application to belong to, so they are not kept: anything still held a
 * day after it was uploaded goes, file and record both. A file sent with
 * an application is never touched here.
 *
 * Scheduled hourly in routes/console.php.
 */
#[Signature('admission:prune-held-documents')]
#[Description('Delete admission form files that were uploaded but never sent')]
class PruneHeldDocuments extends Command
{
    public function handle(): int
    {
        $pruned = 0;

        ApplicationDocument::query()->withoutGlobalScopes()->held()
            ->where('created_at', '<', now()->subHours(ApplicationDocument::HELD_FOR_HOURS))
            ->chunkById(200, function ($documents) use (&$pruned) {
                foreach ($documents as $document) {
                    Storage::disk(ApplicationDocument::DISK)->delete($document->path);
                    $document->delete();
                    $pruned++;
                }
            });

        $this->info("Deleted {$pruned} file(s) that were never sent.");

        return self::SUCCESS;
    }
}
