<?php

declare(strict_types=1);

namespace App\Jobs\Projects;

use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteProject implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Project $project) {}

    public function handle(): void
    {
        // Remove that project's id from all tasks that it belonged to in the tasks table
        $this->project->tasks()->update([
            "project_id" => null,
        ]);

        // Delete project from projects table
        $this->project->delete();
    }
}
