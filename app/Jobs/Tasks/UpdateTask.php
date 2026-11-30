<?php

declare(strict_types=1);

namespace App\Jobs\Tasks;

use App\Http\Payloads\Tasks\NewTask;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateTask implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly NewTask $payload,
        public readonly bool $syncTags = false,
    ) {}

    public function handle(): Task
    {
        // Get the payload and remove the tag_ids
        $data = $this->payload->toArray();
        unset($data['tag_ids']);

        // Update the task without the tags
        $this->task->update($data);

        // Only replace tags when the request explicitly includes the array
        if ($this->syncTags) {
            $this->task->refresh()->tags()->sync($this->payload->tagIds);
        }

        return $this->task->refresh();
    }
}
