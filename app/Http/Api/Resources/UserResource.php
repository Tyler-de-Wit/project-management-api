<?php

declare(strict_types=1);

namespace App\Http\Api\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property User $resource */
final class UserResource extends JsonResource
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
            "email" => [
                "address" => $this->email,
                "verified" => is_null($this->email_verified_at) ? false : true,
            ],
            "created" => [
                "human" => $this->created_at?->diffForHumans(),
                "string" => $this->created_at?->toIso8601String(),
            ],
        ];
    }
}
