<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CreatedResource extends JsonResource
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
            "human" => $this->created_at?->diffForHumans(),
            "string" => $this->created_at?->toIso8601String(),
        ];
    }
}
