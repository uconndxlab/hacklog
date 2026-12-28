<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;

class RestoreProject extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:restore {id : Soft-deleted project ID to restore}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore a soft-deleted project';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $id = $this->argument('id');

        if (! ctype_digit((string) $id)) {
            $this->error('Project ID must be a numeric ID.');

            return self::FAILURE;
        }

        $project = Project::onlyTrashed()->find((int) $id);

        if (! $project) {
            $this->error("No soft-deleted project found with ID {$id}.");

            return self::FAILURE;
        }

        $project->restore();

        $this->info("Restored project #{$project->id} ({$project->name}).");

        return self::SUCCESS;
    }
}
