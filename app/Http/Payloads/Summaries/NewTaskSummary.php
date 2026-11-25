<?php

declare(strict_types=1);

namespace App\Http\Payloads\Summaries;

use Illuminate\Support\Carbon;

final readonly class NewTaskSummary
{
    /**
     * Create a new task summary payload.
     *
     * @param  string  $taskId  The ID of the task for which the summary is being generated.
     * @param  string  $detail  The level of detail for the summary (e.g., "simple" or "detailed").
     */
    public function __construct(public string $taskId, public string $detail) {}

    /**
     * @return array {
     *               task_id: string,
     *               detail: string,
     *               status: string,
     *               active: bool,
     *               snapshot_at: Carbon,
     *               }
     */
    public function toArray(): array
    {
        return [
            'task_id' => $this->taskId,
            'detail' => $this->detail,
            'status' => 'pending',
            'active' => true,
            'snapshot_at' => now(),
        ];
    }
}
