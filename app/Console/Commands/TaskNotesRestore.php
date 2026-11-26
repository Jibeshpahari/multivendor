<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TaskNotesRestore extends Command
{
    protected $signature = 'tasknotes:restore';

    protected $description = 'Restore task notes & topics from the JSON backup';

    public function handle(\App\Services\TaskNoteBackup $backup)
    {
        $r = $backup->import();
        $this->info("Restored {$r['notes']} notes, {$r['topics']} topics ({$r['skipped']} skipped).");
    }
}
