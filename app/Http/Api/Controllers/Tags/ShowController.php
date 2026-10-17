<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Tags;

use App\Http\Api\Resources\TagResource;
use App\Models\Tag;

final readonly class ShowController
{
    public function __invoke(Tag $tag): TagResource
    {
        return new TagResource($tag);
    }
}
