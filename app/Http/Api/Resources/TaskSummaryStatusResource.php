<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\TaskSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property TaskSummary $resource */
final class TaskSummaryStatusResource extends JsonResource
{
    /**
     * Remove the "data" wrapper from the response.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'task_id' => $this->task_id,
            'active' => $this->active,
            'status' => $this->status,
            'detail' => $this->detail,
            'created' => new CreatedResource($this),
        ];
    }
}
