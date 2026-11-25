<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Summaries;

use App\Http\Api\Responses\MessageResponse;
use App\Models\TaskSummary;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadTaskSummaryController
{
    /**
     * Handle the incoming request to download a completed task summary.
     *
     * @param  TaskSummary  $summary  The task summary model instance.
     * @return MessageResponse|StreamedResponse A response containing the PDF file or an error message.
     */
    public function __invoke(
        TaskSummary $summary,
    ): MessageResponse|StreamedResponse {
        // Check if the task summary is completed before allowing download
        if ($summary->status !== 'completed') {
            $message =
                $summary->status === 'failed'
                    ? 'PDF generation failed. Request a new summary.'
                    : 'PDF generation is in progress. Check the status endpoint until it is ready.';

            return new MessageResponse($message, Response::HTTP_CONFLICT);
        }

        // Check if the PDF file exists in storage before attempting to download
        if (
            ! $summary->file_path ||
            ! Storage::disk('local')->exists($summary->file_path)
        ) {
            Log::warning('Task summary PDF is missing.', [
                'summary_id' => $summary->getKey(),
            ]);

            return new MessageResponse(
                'Sorry, this PDF is unavailable. Use the create summary endpoint to generate a new one.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        // Download the PDF file from storage and return it as a response with appropriate headers
        return Storage::disk('local')->download(
            $summary->file_path,
            'task-summary.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
