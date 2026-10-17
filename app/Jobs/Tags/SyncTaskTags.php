<?php

declare(strict_types=1);

namespace App\Jobs\Tags;

use App\Http\Payloads\Tags\SyncTags;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncTaskTags implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly SyncTags $payload,
    ) {}

    public function handle(): Task
    {
        $this->task->tags()->sync($this->payload->tagIds);

        return $this->task->refresh();
    }
}
