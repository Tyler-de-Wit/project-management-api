<?php

declare(strict_types=1);

namespace App\Jobs\Attachments;

use App\Http\Payloads\Attachments\SyncAttachments;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SyncTaskAttachments implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly SyncAttachments $payload,
    ) {}

    public function handle(): Task
    {
        // Detach attachments omitted from the requested list
        $this->task->attachments()->whereNotIn('_id', $this->payload->attachmentIds)->update([
            'attachmentable_id' => null,
            'attachmentable_type' => null,
        ]);

        // Attach the requested attachments to this task
        Attachment::query()->whereIn('_id', $this->payload->attachmentIds)->update([
            'attachmentable_id' => $this->task->getKey(),
            'attachmentable_type' => $this->task->getMorphClass(),
        ]);

        return $this->task->refresh();
    }
}
