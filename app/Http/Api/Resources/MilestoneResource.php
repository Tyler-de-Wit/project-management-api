<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\Milestone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Milestone $resource */
final class MilestoneResource extends JsonResource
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
            "title" => $this->title,
            "description" => $this->description,
            "due_date" => $this->due_date,
            "completed_at" => $this->completed_at,
            "project" => new ProjectResource($this->whenLoaded("project")),
        ];
    }
}
