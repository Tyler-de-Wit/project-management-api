<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Summaries;

use App\Http\Api\Requests\Summaries\GenerateTaskSummaryRequest;
use App\Http\Api\Resources\TaskSummaryStatusResource;
use App\Http\Api\Responses\ModelResponse;
use App\Jobs\Summaries\GenerateTaskSummary;
use App\Models\Task;
use App\Models\TaskSummary;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class CreateTaskSummaryController
{
    /**
     * Create a new task summary controller instance.
     *
     * @param  Dispatcher  $bus  The command bus for dispatching jobs.
     */
    public function __construct(private Dispatcher $bus) {}

    /**
     * Handle the incoming request to create a new task summary.
     *
     * @param  GenerateTaskSummaryRequest  $request  The validated request containing the task summary details.
     * @param  Task  $task  The task model instance for which the summary is being generated.
     * @return ModelResponse A response containing the status of the created or existing task summary.
     */
    public function __invoke(
        GenerateTaskSummaryRequest $request,
        Task $task,
    ): ModelResponse {
        // Get the payload which also validates the request
        $payload = $request->payload($task);

        // Check if a matching active task summary already exists
        $existingTaskSummary = TaskSummary::query()
            ->where('task_id', $task->getKey())
            ->where('detail', $payload->detail)
            ->where('active', true)
            ->first();

        if ($existingTaskSummary) {
            return new ModelResponse(
                data: new TaskSummaryStatusResource($existingTaskSummary),
                status: Response::HTTP_ACCEPTED,
            );
        }

        // Create the pending task summary in the database
        try {
            $taskSummary = TaskSummary::query()->create($payload->toArray());
        } catch (Throwable $exception) {
            // Handle concurrent requests creating the same summary
            $existingTaskSummary = TaskSummary::query()
                ->where('task_id', $task->getKey())
                ->where('detail', $payload->detail)
                ->where('active', true)
                ->first();

            if (! $existingTaskSummary) {
                throw $exception;
            }

            return new ModelResponse(
                data: new TaskSummaryStatusResource($existingTaskSummary),
                status: Response::HTTP_ACCEPTED,
            );
        }

        // Dispatch the PDF generation job
        try {
            $this->bus->dispatch(
                new GenerateTaskSummary(taskSummary: $taskSummary),
            );
        } catch (Throwable $exception) {
            $taskSummary->update([
                'status' => 'failed',
                'active' => false,
                'output_url' => null,
            ]);

            throw $exception;
        }

        // Return the pending task summary
        return new ModelResponse(
            data: new TaskSummaryStatusResource($taskSummary),
            status: Response::HTTP_ACCEPTED,
        );
    }
}
