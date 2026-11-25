<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\ChecklistItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChecklistItem $resource */
final class ChecklistItemResource extends JsonResource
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
            'id' => $this->id,
            'label' => $this->label,
            'completed' => $this->completed,
            'task_id' => $this->whenLoaded('task', fn ($task) => $task->id),
        ];
    }
}
