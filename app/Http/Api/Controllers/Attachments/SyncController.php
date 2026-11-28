<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Attachments;

use App\Http\Api\Requests\Attachments\SyncAttachmentRequest;
use App\Http\Api\Resources\TaskAttachmentSyncResource;
use App\Http\Api\Responses\MessageResponse;
use App\Http\Api\Responses\ModelResponse;
use App\Jobs\Attachments\SyncTaskAttachments;
use App\Models\Task;
use App\Models\TaskAttachmentSync;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class SyncController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(SyncAttachmentRequest $request, Task $task): ModelResponse|MessageResponse
    {
        // Get the attachment IDs from the request and sort them to ensure consistent ordering for comparison
        $attachmentIds = $request->payload($task)->attachmentIds;
        sort($attachmentIds);

        // Add the sync record to the database
        // The unique index also prevents concurrent requests from creating two active syncs
        try {
            $sync = TaskAttachmentSync::query()->create([
                'task_id' => $task->getKey(),
                'attachment_ids' => $attachmentIds,
                'detach_ids' => null,
                'completed_operations' => [],
                'failed_operations' => [],
                'error' => null,
                'status' => 'pending',
                'active' => true,
            ]);
        } catch (Throwable $exception) {
            // If the sync record could not be created, check if there is already an active sync for this task
            $sync = TaskAttachmentSync::query()
                ->where('task_id', $task->getKey())
                ->where('active', true)
                ->first();

            // If there is no active sync, rethrow the exception to indicate that the sync could not be created
            if (! $sync) {
                throw $exception;
            }

            // If there is an active sync, check if the attachment IDs match the requested attachment IDs
            if ($sync->attachment_ids !== $attachmentIds) {
                return new MessageResponse('An attachment sync is already active for this task.', Response::HTTP_CONFLICT);
            }

            // If there is an active sync and the attachment IDs match, return the existing sync record
            return new ModelResponse(new TaskAttachmentSyncResource($sync), Response::HTTP_ACCEPTED);
        }

        // Dispatch the sync job to the queue
        try {
            $this->bus->dispatch(new SyncTaskAttachments($sync));
        } catch (Throwable $exception) {
            // Do not leave a sync active if dispatching it fails
            if ($sync->refresh()->active) {
                $sync->update(['status' => 'failed', 'active' => false, 'error' => 'dispatch_failed']);
            }
            Log::warning('Task attachment sync dispatch failed.', [
                'sync_id' => $sync->getKey(),
                'exception_type' => $exception::class,
            ]);

            throw $exception;
        }

        // Return the sync record with a 202 Accepted status to indicate that the sync is in progress
        return new ModelResponse(new TaskAttachmentSyncResource($sync->refresh()), Response::HTTP_ACCEPTED);
    }
}
