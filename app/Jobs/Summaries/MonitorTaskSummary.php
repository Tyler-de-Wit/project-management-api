<?php

declare(strict_types=1);

namespace App\Jobs\Summaries;

use App\Models\TaskSummary;
use App\Services\PdfCoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class MonitorTaskSummary implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $summaryId) {}

    /**
     * Execute the job.
     */
    public function handle(PdfCoService $pdf): void
    {
        // Get the task summary from the database
        $summary = TaskSummary::find($this->summaryId);

        // If the summary is not found or is no longer active exit early
        if (! $summary || ! $summary->active) {
            return;
        }

        try {
            // Time out the job if it has been running for too long
            if (
                $summary->created_at
                    ->addMinutes(config('pdfco.timeout_minutes'))
                    ->isPast()
            ) {
                throw new \RuntimeException('Generation timed out.');
            }

            // If the PDF is still being generated, re-dispatch the job to check again later
            if ($pdf->status($summary->pdfco_job_id) === 'working') {
                self::dispatch($this->summaryId)->delay(
                    now()->addSeconds(config('pdfco.poll_seconds')),
                );

                return;
            }

            // Download the completed PDF and store it locally
            $path = 'task-summaries/'.$summary->getKey().'.pdf';
            if (
                ! Storage::disk('local')->put(
                    $path,
                    $pdf->download($summary->output_url),
                )
            ) {
                throw new \RuntimeException('PDF storage failed.');
            }

            // Update the task summary in the database to mark it as completed
            $summary->update([
                'status' => 'completed',
                'active' => false,
                'file_path' => $path,
                'output_url' => null,
            ]);
        } catch (Throwable $exception) {
            // Log the errors and update the failure in the database
            Log::warning('Task summary generation failed.', [
                'summary_id' => $this->summaryId,
                'exception_type' => $exception::class,
            ]);
            $summary->update([
                'status' => 'failed',
                'active' => false,
                'output_url' => null,
            ]);
        }
    }
}
