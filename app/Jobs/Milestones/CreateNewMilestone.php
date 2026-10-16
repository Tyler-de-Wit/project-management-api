<?php

declare(strict_types=1);

namespace App\Jobs\Milestones;

use App\Http\Payloads\Milestones\NewMilestone;
use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CreateNewMilestone implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewMilestone $payload) {}

    public function handle(): Milestone
    {
        $milestone = Milestone::query()->create($this->payload->toArray());

        return $milestone;
    }
}
