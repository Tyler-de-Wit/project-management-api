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
        public string $completedAt,
    ) {}

    /**
     * @return array{
     *     projectId: string,
     *     name: string,
     *     description: string,
     *     dueDate: string,
     *     completedAt: string,
     * }
     */
    public function toArray(): array
    {
        return [
            "project_id" => $this->projectId,
            "title" => $this->title,
            "description" => $this->description,
            "due_date" => $this->dueDate,
            "completed_at" => $this->completedAt,
        ];
    }
}
