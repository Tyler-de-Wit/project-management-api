<?php

declare(strict_types=1);

namespace App\Jobs\ChecklistItems;

use App\Models\ChecklistItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteChecklistItem implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ChecklistItem $checklistItem) {}

    public function handle(): void
    {
        // Delete checklist item from checklist_items table
        $this->checklistItem->delete();
    }
}
