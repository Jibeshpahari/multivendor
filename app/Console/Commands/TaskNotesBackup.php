<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TaskNotesBackup extends Command
{
    protected $signature = 'tasknotes:backup';
    protected $description = 'Export task notes & topics to database/backups/task_notes.json';

    /**
     * Execute the console command.
     */
    public function handle(\App\Services\TaskNoteBackup $backup)
    {
        $n = $backup->export();
        $n === null
            ? $this->warn('Skipped: DB is empty and a backup already exists.')
            : $this->info("Backed up {$n} notes.");
    }
}
