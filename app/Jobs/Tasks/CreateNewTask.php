<?php

declare(strict_types=1);

namespace App\Jobs\Tasks;

use App\Http\Payloads\Tasks\NewTask;
use App\Jobs\Webhooks\SendTaskCreatedWebhook;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CreateNewTask implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewTask $payload) {}

    public function handle(): Task
    {
        // Get the payload and remove the tag_ids
        $data = $this->payload->toArray();
        unset($data['tag_ids']);

        // Create the task without the tags first, then sync the tags afterward
        $task = Task::query()->create($data);

        // Sync the tags from the payload to the task
        $task->tags()->sync($this->payload->tagIds);

        // NOTE:  the test route needs to be switched on first
        // SendTaskCreatedWebhook::dispatch($task);

        return $task;
    }
}
