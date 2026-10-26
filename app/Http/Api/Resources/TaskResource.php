<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Task $resource */
final class TaskResource extends JsonResource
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
            "id" => $this->id,
            "name" => $this->name,
            "description" => $this->description,
            "status" => $this->status,
            "due_date" => $this->due_date?->format("d-m-Y"),
            "created" => new CreatedResource($this),
            "project" => new ProjectResource($this->whenLoaded("project")),
            "assigned_to" => new UserResource($this->whenLoaded("user")),
            "checklist_items" => ChecklistItemResource::collection($this->whenLoaded("checklistItems")),
            "tags" => TagResource::collection($this->whenLoaded("tags")),
        ];
    }
}
