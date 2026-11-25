<?php

return [
    // API key for PDF.co
    'key' => env('PDFCO_API_KEY'),

    // The time between automatically re-dispatching the MonitorTaskSummary job
    'poll_seconds' => (int) env('PDFCO_POLL_SECONDS', 3),

    // Time that after which a PDF.co request will timeout and fail
    'timeout_minutes' => (int) env('PDFCO_TIMEOUT_MINUTES', 15),

    // Custom rate limit for the request a summary's status endpoint
    'status_rate_limit' => (int) env('PDF_SUMMARY_STATUS_RATE_LIMIT', 60),
];
