<?php

namespace App\Console\Commands;

use App\Support\UploadVault;
use Illuminate\Console\Command;

/**
 * Keeps the safe copy of users' uploads (App\Support\UploadVault) up to date and puts back any upload
 * missing from public/ (e.g. after a deployment replaced the code folder).
 *
 *   php artisan uploads:sync            copy new uploads to the vault + restore missing ones (scheduled)
 *   php artisan uploads:sync --restore  only put missing files back (run after each deployment)
 *   php artisan uploads:sync --backup   only copy uploads into the vault (run before a deployment)
 */
class SyncUploads extends Command
{
    protected $signature = 'uploads:sync {--restore : Only put missing files back into public/} {--backup : Only copy uploads into the vault}';

    protected $description = 'Back up users\' uploads to the upload vault and restore any that are missing from public/';

    public function handle(): int
    {
        $keep = !$this->option('restore');
        $restore = !$this->option('backup');
        $result = UploadVault::sync($keep, $restore);

        $this->info('Upload vault: ' . UploadVault::root());
        $this->info($result['kept'] . ' file(s) backed up, ' . $result['restored'] . ' file(s) restored.');

        return self::SUCCESS;
    }
}
