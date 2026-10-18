<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Milestones;

use App\Http\Api\Resources\MilestoneResource;
use App\Models\Milestone;

final readonly class ShowController
{
    public function __invoke(Milestone $milestone): MilestoneResource
    {
        $milestone->load(["project"]);

        return new MilestoneResource($milestone);
    }
}
