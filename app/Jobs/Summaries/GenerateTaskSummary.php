<?php

declare(strict_types=1);

namespace App\Jobs\Summaries;

use App\Models\Task;
use App\Models\TaskSummary;
use App\Services\PdfCoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

final class GenerateTaskSummary implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly TaskSummary $taskSummary) {}

    /**
     * Execute the job.
     */
    public function handle(PdfCoService $pdf): void
    {
        $summary = $this->taskSummary;

        // Prevent an existing summary from being processed again
        if ($summary->status !== 'pending' || ! $summary->active) {
            return;
        }

        // Retrieve the task from the database
        $task = Task::findOrFail($summary->task_id);

        // Eager load the user onto the task
        $task->loadMissing(['user']);

        // Eager load the other resource relationships if the detailed summary is requested
        if ($summary->detail === 'detailed') {
            $task->loadMissing([
                'project',
                'checklistItems',
                'tags',
                'comments.user',
            ]);
        }

        // Render the task summary HTML template
        $html = view('pdf.task-summary', [
            'task' => $task,
            'detail' => $summary->detail,
            'summary' => $summary,
        ])->render();

        // Submit the HTML to PDF.co
        $result = $pdf->submit($html);

        // Update the task summary in the database with the PDF.co response
        $summary->update([
            'pdfco_job_id' => $result['job_id'],
            'output_url' => $result['output_url'],
            'status' => 'processing',
        ]);

        // Dispatch the job responsible for monitoring PDF generation
        MonitorTaskSummary::dispatch($summary->getKey());
    }

    public function failed(?Throwable $exception): void
    {
        // Log specific details about the failure
        Log::warning('Task summary submission failed.', [
            'summary_id' => $this->taskSummary->getKey(),
            'exception' => $exception?->getMessage(),
        ]);

        // Update the task summary in the database to reflect the failure
        TaskSummary::query()
            ->whereKey($this->taskSummary->getKey())
            ->update([
                'status' => 'failed',
                'active' => false,
                'output_url' => null,
            ]);
    }
}
