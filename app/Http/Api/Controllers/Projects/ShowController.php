<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Projects;

use App\Http\Api\Resources\ProjectResource;
use App\Models\Project;

final readonly class ShowController
{
    public function __invoke(Project $project): ProjectResource
    {
        return new ProjectResource($project);
    }
}
