<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\TaskAttachmentSync;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property TaskAttachmentSync $resource */
final class TaskAttachmentSyncResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'task_id' => $this->task_id,
            'status' => $this->status,
            'active' => $this->active,
            'attachment_ids' => $this->attachment_ids,
            'completed_operations' => $this->completed_operations,
            'failed_operations' => $this->failed_operations,
            'error' => $this->error,
            'created' => new CreatedResource($this),
        ];
    }
}
