<?php

declare(strict_types=1);

namespace App\Jobs\Projects;

use App\Http\Payloads\Projects\NewProject;
use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateProject implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Project $project,
        public readonly NewProject $payload,
    ) {}

    public function handle(): Project
    {
        $this->project->update($this->payload->toArray());

        return $this->project->refresh();
    }
}
