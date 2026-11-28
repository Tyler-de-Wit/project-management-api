<?php

declare(strict_types=1);

namespace App\Jobs\Attachments;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\TaskAttachmentSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class SyncTaskAttachments implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(public readonly TaskAttachmentSync $sync) {}

    public function handle(): void
    {
        // Refresh the sync model to ensure we have the latest state
        $sync = $this->sync->refresh();
        if (! $sync->active) {
            return;
        }

        // Mark the sync as processing to prevent other jobs from picking it up
        $sync->update(['status' => 'processing']);
        Log::info('Task attachment sync started.', ['sync_id' => $sync->getKey()]);

        // Fetch the task to ensure it exists and is up-to-date
        $task = Task::findOrFail($sync->task_id);

        // Keep the original detach list so retries can resume after partial work
        if ($sync->detach_ids === null) {
            $sync->update([
                'detach_ids' => $task->attachments()->whereNotIn('_id', $sync->attachment_ids)->get()->modelKeys(),
            ]);
        }

        $completed = $sync->completed_operations;
        $failed = [];
        $retry = false;

        // Process detach and attach operations
        foreach (['detach' => $sync->detach_ids, 'attach' => $sync->attachment_ids] as $action => $ids) {
            foreach ($ids as $id) {
                $operation = ['attachment_id' => $id, 'action' => $action];
                if (in_array($operation, $completed, true)) {
                    continue;
                }

                // Attempt to find the attachment and perform the operation
                try {
                    $attachment = Attachment::find($id);

                    // If the attachment doesn't exist and we're trying to attach it, mark it as failed and continue on to the next attachment
                    if (! $attachment && $action === 'attach') {
                        $failed[] = $operation + ['reason' => 'not_found'];

                        continue;
                    }

                    // Only detach an attachment if it still belongs to this task
                    if ($attachment && ($action === 'attach' || (
                        $attachment->attachmentable_id === $task->getKey() &&
                        $attachment->attachmentable_type === $task->getMorphClass()
                    ))) {
                        $attachment->update([
                            'attachmentable_id' => $action === 'attach' ? $task->getKey() : null,
                            'attachmentable_type' => $action === 'attach' ? $task->getMorphClass() : null,
                        ]);
                    }

                    // Mark the operation as completed
                    $completed[] = $operation;

                    // Update the sync model with the completed operations so that if the job is retried, it can resume from where it left off
                    $sync->update(['completed_operations' => $completed]);
                } catch (Throwable $exception) {
                    $failed[] = $operation + ['reason' => 'update_failed'];
                    $retry = true;
                    Log::warning('Task attachment sync operation failed.', [
                        'sync_id' => $sync->getKey(),
                        'attachment_id' => $id,
                        'action' => $action,
                        'exception_type' => $exception::class,
                    ]);
                }
            }
        }

        // Update the sync model with the failed operations so that if the job is retried, it can resume from where it left off
        $sync->update(['failed_operations' => $failed]);

        // If there are failed operations, mark the sync as retrying so that it can be retried later
        if ($retry) {
            $sync->update(['status' => 'retrying']);
            throw new RuntimeException('Task attachment sync has operations to retry.');
        }

        // If there are no failed operations, mark the sync as completed
        $status = $failed === [] ? 'completed' : ($completed === [] ? 'failed' : 'partially_failed');

        // Mark the sync as completed and inactive
        $sync->update(['status' => $status, 'active' => false, 'error' => null]);
        Log::info('Task attachment sync finished.', ['sync_id' => $sync->getKey(), 'status' => $status]);
    }

    public function failed(?Throwable $exception): void
    {
        // Refresh the sync model to ensure we have the latest state
        $sync = $this->sync->refresh();
        if (! $sync->active) {
            return;
        }

        // Get the status as fully failed or partially failed
        $status = $sync->completed_operations === [] ? 'failed' : 'partially_failed';

        // Mark the sync as failed and inactive
        $sync->update(['status' => $status, 'active' => false, 'error' => 'processing_failed']);
        Log::warning('Task attachment sync failed.', [
            'sync_id' => $sync->getKey(),
            'status' => $status,
            'exception_type' => $exception ? $exception::class : null,
        ]);
    }
}
