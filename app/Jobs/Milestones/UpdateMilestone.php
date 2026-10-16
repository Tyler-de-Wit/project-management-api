<?php

declare(strict_types=1);

namespace App\Jobs\Milestones;

use App\Http\Payloads\Milestones\NewMilestone;
use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateMilestone implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Milestone $milestone,
        public readonly NewMilestone $payload,
    ) {}

    public function handle(): Milestone
    {
        $this->milestone->update($this->payload->toArray());

        return $this->milestone->refresh();
    }
}
