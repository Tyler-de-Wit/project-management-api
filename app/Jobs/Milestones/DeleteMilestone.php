<?php

declare(strict_types=1);

namespace App\Jobs\Milestones;

use App\Models\Milestone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteMilestone implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Milestone $milestone) {}

    public function handle(): void
    {
        // Delete milestone from milestones table
        $this->milestone->delete();
    }
}
