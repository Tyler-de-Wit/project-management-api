<?php

declare(strict_types=1);

namespace App\Jobs\ChecklistItems;

use App\Http\Payloads\ChecklistItems\NewChecklistItem;
use App\Models\ChecklistItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateChecklistItem implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ChecklistItem $checklistItem,
        public readonly NewChecklistItem $payload,
    ) {}

    public function handle(): ChecklistItem
    {
        $this->checklistItem->update($this->payload->toArray());

        return $this->checklistItem->refresh();
    }
}
