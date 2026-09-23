<?php

declare(strict_types=1);

namespace App\Jobs\Projects;

use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteProject implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Project $project)
    {
        $this->project->delete();
    }
}
