<?php

declare(strict_types=1);

namespace App\Jobs\Projects;

use App\Http\Payloads\Projects\NewProject;
use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CreateNewProject implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewProject $payload) {}

    public function handle(): Project
    {
        $project = Project::query()->create($this->payload->toArray());

        return $project;
    }
}
