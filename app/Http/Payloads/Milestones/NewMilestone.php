<?php

declare(strict_types=1);

namespace App\Http\Payloads\Milestones;

final readonly class NewMilestone
{
    public function __construct(
        public string $projectId,
        public string $title,
        public string $description,
        public string $dueDate,
        public ?string $completedAt = null,
    ) {}

    /**
     * @return array{
     *     project_id: string,
     *     title: string,
     *     description: string,
     *     due_date: string,
     *     completed_at: string|null,
     * }
     */
    public function toArray(): array
    {
        return [
            'project_id' => $this->projectId,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->dueDate,
            'completed_at' => $this->completedAt,
        ];
    }
}
