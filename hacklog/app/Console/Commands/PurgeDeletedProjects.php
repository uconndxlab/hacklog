<?php

namespace App\Console\Commands;

use App\Models\Project;
use Illuminate\Console\Command;

class PurgeDeletedProjects extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:purge
                            {id? : Soft-deleted project ID to permanently delete}
                            {--list : List soft-deleted projects without deleting}
                            {--all : Permanently delete all soft-deleted projects}
                            {--older-than= : Permanently delete projects soft-deleted more than N days ago}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List or permanently delete soft-deleted projects';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $id = $this->argument('id');
        $listOnly = (bool) $this->option('list');
        $all = (bool) $this->option('all');
        $olderThan = $this->option('older-than');

        if ($listOnly) {
            $trashed = Project::onlyTrashed()->orderBy('deleted_at', 'desc')->get();

            if ($trashed->isEmpty()) {
                $this->info('No soft-deleted projects found.');

                return self::SUCCESS;
            }

            $this->renderProjectsTable($trashed);

            return self::SUCCESS;
        }

        if ($id === null && ! $all && $olderThan === null) {
            $this->error('Specify a project ID, --all, --older-than=<days>, or --list.');

            return self::FAILURE;
        }

        if ($id !== null) {
            if (! ctype_digit((string) $id)) {
                $this->error('Project ID must be a numeric ID.');

                return self::FAILURE;
            }

            $project = Project::onlyTrashed()->find((int) $id);

            if (! $project) {
                $this->error("No soft-deleted project found with ID {$id}.");

                return self::FAILURE;
            }

            $targets = collect([$project]);
        } else {
            $query = Project::onlyTrashed()->orderBy('deleted_at', 'asc');

            if ($olderThan !== null) {
                if (! ctype_digit((string) $olderThan)) {
                    $this->error('The --older-than option must be a non-negative integer (number of days).');

                    return self::FAILURE;
                }

                $cutoff = now()->subDays((int) $olderThan);
                $query->where('deleted_at', '<=', $cutoff);
            }

            $targets = $query->get();

            if ($targets->isEmpty()) {
                $this->info('No matching soft-deleted projects found.');

                return self::SUCCESS;
            }
        }

        $this->renderProjectsTable($targets);

        $count = $targets->count();
        $label = $count === 1 ? '1 soft-deleted project' : "{$count} soft-deleted projects";

        if (! $this->option('force')) {
            $confirmed = $this->confirm(
                "Permanently delete {$label} and all associated data? This cannot be undone."
            );

            if (! $confirmed) {
                $this->info('Purge cancelled.');

                return self::SUCCESS;
            }
        }

        foreach ($targets as $project) {
            $project->forceDelete();
        }

        $this->info("Permanently deleted {$label}.");

        return self::SUCCESS;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Project>  $projects
     */
    private function renderProjectsTable($projects): void
    {
        $this->table(
            ['ID', 'Name', 'Status', 'Deleted At'],
            $projects->map(fn (Project $project): array => [
                $project->id,
                $project->name,
                $project->status,
                $project->deleted_at?->toDateTimeString() ?? '',
            ])->all()
        );
    }
}
