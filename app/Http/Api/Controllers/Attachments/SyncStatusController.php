<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Attachments;

use App\Http\Api\Resources\TaskAttachmentSyncResource;
use App\Http\Api\Responses\ModelResponse;
use App\Models\Task;
use App\Models\TaskAttachmentSync;

final readonly class SyncStatusController
{
    public function __invoke(Task $task, TaskAttachmentSync $sync): ModelResponse
    {
        // Ensure the sync belongs to the task
        abort_unless($sync->task_id === $task->getKey(), 404);

        // Return the task attachment sync's current status
        return new ModelResponse(data: new TaskAttachmentSyncResource($sync));
    }
}
