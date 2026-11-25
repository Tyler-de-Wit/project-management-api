<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Summaries;

use App\Http\Api\Resources\TaskSummaryStatusResource;
use App\Http\Api\Responses\ModelResponse;
use App\Models\TaskSummary;
use Symfony\Component\HttpFoundation\Response;

final readonly class TaskSummaryStatusController
{
    /**
     * Handle the incoming request to get the status of a task summary.
     *
     * @param  TaskSummary  $summary  The task summary model instance.
     * @return ModelResponse A response containing the task summary status.
     */
    public function __invoke(TaskSummary $summary): ModelResponse
    {
        return new ModelResponse(
            data: new TaskSummaryStatusResource($summary),
            status: Response::HTTP_OK,
        );
    }
}
