<?php

declare(strict_types=1);

namespace App\Http\Payloads\ChecklistItems;

final readonly class NewChecklistItem
{
    public function __construct(
        public string $label,
        public int $completed,
        public string $taskId,
    ) {}

    /**
     * @return array {
     *               label: string,
     *               completed: int,
     *               task_id: string,
     *               }
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'completed' => $this->completed,
            'task_id' => $this->taskId,
        ];
    }
}
