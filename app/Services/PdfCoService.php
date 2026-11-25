<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PdfCoService
{
    /**
     * Submit HTML to PDF.co for conversion to PDF.
     *
     * @param  string  $html  The HTML content to convert.
     * @return array An array containing the job ID and output URL.
     *
     * @throws RuntimeException If the submission fails or the response is invalid.
     */
    public function submit(string $html): array
    {
        // Submit the HTML to PDF.co for asynchronous conversion to PDF
        $response = Http::timeout(30)
            ->withHeaders(['x-api-key' => config('pdfco.key')])
            ->post('https://api.pdf.co/v1/pdf/convert/from/html', [
                'html' => $html,
                'async' => true,
                'name' => 'task-summary.pdf',
            ])
            ->throw()
            ->json();

        // Validate the response to ensure it contains the expected job ID and output URL
        if (
            ($response['error'] ?? true) ||
            empty($response['jobId']) ||
            empty($response['url'])
        ) {
            throw new RuntimeException('PDF submission failed.');
        }

        // Return the job ID and output URL for tracking and downloading the generated PDF
        return [
            'job_id' => $response['jobId'],
            'output_url' => $response['url'],
        ];
    }

    /**
     * Check the status of a PDF.co job.
     *
     * @param  string  $jobId  The job ID to check.
     * @return string The status of the job ('working' or 'success').
     *
     * @throws RuntimeException If the status check fails or the response is invalid.
     */
    public function status(string $jobId): string
    {
        // Check the status of the PDF.co job using the provided job ID
        $response = Http::timeout(15)
            ->withHeaders(['x-api-key' => config('pdfco.key')])
            ->get('https://api.pdf.co/v1/job/check', ['jobid' => $jobId])
            ->throw()
            ->json();

        // Validate the response to ensure it contains a valid status
        if (
            ($response['error'] ?? false) ||
            ! in_array($response['status'] ?? null, ['working', 'success'], true)
        ) {
            throw new RuntimeException('PDF status check failed.');
        }

        // Return the status of the job ('working' or 'success')
        return $response['status'];
    }

    /**
     * Download the generated PDF from a given URL.
     *
     * @param  string  $url  The URL to download the PDF from.
     * @return string The binary content of the downloaded PDF.
     *
     * @throws RuntimeException If the download fails or the response is not a valid PDF.
     */
    public function download(string $url): string
    {
        // Download the generated PDF from the provided URL
        $response = Http::timeout(30)->withoutRedirecting()->get($url);

        // Validate the response to ensure it is successful and starts with the PDF header
        if (
            ! $response->successful() ||
            ! str_starts_with($response->body(), '%PDF-')
        ) {
            throw new RuntimeException('PDF download failed.');
        }

        // Return the binary content of the downloaded PDF
        return $response->body();
    }
}
