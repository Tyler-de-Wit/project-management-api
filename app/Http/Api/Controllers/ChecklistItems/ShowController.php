<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\ChecklistItems;

use App\Http\Api\Resources\ChecklistItemResource;
use App\Models\ChecklistItem;

final readonly class ShowController
{
    public function __invoke(ChecklistItem $checklistItem): ChecklistItemResource
    {
        return new ChecklistItemResource($checklistItem);
    }
}
