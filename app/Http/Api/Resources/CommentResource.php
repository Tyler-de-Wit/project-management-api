<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Comment $resource */
final class CommentResource extends JsonResource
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
            "content" => $this->content,
            "commentable" => [
                "id" => $this->commentable_id,
                "type" => $this->commentable_type,
            ],
            "created" => [
                "human" => $this->created_at?->diffForHumans(),
                "string" => $this->created_at?->toIso8601String(),
            ],
            "user" => new UserResource($this->whenLoaded("user")),
        ];
    }
}
