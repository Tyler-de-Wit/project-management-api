<?php

declare(strict_types=1);

namespace App\Http\Payloads\ChecklistItems;

final readonly class NewChecklistItem
{
    public function __construct(public string $label, public bool $completed) {}

    /**
     * @return array {
     *     label: string,
     *     completed: bool,
     * }
     */
    public function toArray(): array
    {
        return [
            "label" => $this->label,
            "completed" => $this->completed,
        ];
    }
}
