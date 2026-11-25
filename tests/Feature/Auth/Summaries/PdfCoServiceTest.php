<?php

declare(strict_types=1);

use App\Services\PdfCoService;
use Illuminate\Support\Facades\Http;

it('submits html asynchronously', function (): void {
    // Arrange a successful PDF submission response
    Http::fake([
        'api.pdf.co/v1/pdf/convert/from/html' => Http::response([
            'error' => false,
            'jobId' => 'job-1',
            'url' => 'https://example.com/output.pdf',
        ]),
    ]);

    // Act by submitting the HTML
    $result = new PdfCoService()->submit('<p>Example</p>');

    // Assert the job is returned and the request was asynchronous
    expect($result['job_id'])
        ->toBe('job-1')
        ->and($result['output_url'])
        ->toBe('https://example.com/output.pdf');
    Http::assertSent(
        fn ($request) => $request->url() ===
            'https://api.pdf.co/v1/pdf/convert/from/html' &&
            $request['async'] === true,
    );
});

it('checks the status of a PDF job', function (): void {
    // Arrange a successful PDF job status response
    Http::fake([
        'api.pdf.co/v1/job/check*' => Http::response([
            'status' => 'success',
            'error' => false,
        ]),
    ]);

    // Act and assert the job status is returned
    expect(new PdfCoService()->status('job-1'))->toBe('success');
});

it('downloads a generated PDF', function (): void {
    // Arrange a valid PDF response
    Http::fake(['example.com/output.pdf' => Http::response('%PDF-1.7 test')]);

    // Act and assert the PDF content is returned
    expect(
        new PdfCoService()->download('https://example.com/output.pdf'),
    )->toBe('%PDF-1.7 test');
});

it('rejects invalid generated files', function (): void {
    // Arrange a download response that does not contain a PDF
    Http::fake(['example.com/*' => Http::response('not a pdf')]);

    // Act and assert that the service rejects the invalid file
    new PdfCoService()->download('https://example.com/output.pdf');
})->throws(RuntimeException::class);

it('rejects failed submissions', function (): void {
    // Arrange a failed PDF submission response
    Http::fake(['api.pdf.co/*' => Http::response(['error' => true])]);

    // Act and assert that the service rejects the submission
    new PdfCoService()->submit('<p>Example</p>');
})->throws(RuntimeException::class);
