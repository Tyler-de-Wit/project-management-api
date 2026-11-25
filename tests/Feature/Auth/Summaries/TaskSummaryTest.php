<?php

declare(strict_types=1);

use App\Jobs\Summaries\GenerateTaskSummary;
use App\Jobs\Summaries\MonitorTaskSummary;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSummary;
use App\Models\User;
use App\Services\PdfCoService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    // Arrange a user, project and task for the tests to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->task = Task::create([
        'name' => 'Test task',
        'status' => 'todo',
        'assigned_to' => $this->user->getKey(),
        'project_id' => $this->project->getKey(),
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken('test-token')->plainTextToken;
    $this->withToken($token);

    // Fake the queue and storage for the tests to use
    Queue::fake();
    Storage::fake('local');
});

it('queues a job when a summary is requested', function (): void {
    // Act and assert the summary request is accepted
    $id = $this->postJson('/api/v1/summaries/tasks/'.$this->task->getKey())
        ->assertAccepted()
        ->json('id');

    // Assert the generation job references the pending summary
    Queue::assertPushed(
        GenerateTaskSummary::class,
        fn ($job) => $job->taskSummary->getKey() === $id,
    );
    Queue::assertNotPushed(MonitorTaskSummary::class);
});

it('deduplicates requests for an active summary', function (): void {
    // Arrange an existing active summary
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'pending',
        'active' => true,
        'snapshot_at' => now(),
    ]);

    // Act and assert the existing summary is returned without another job
    $this->postJson('/api/v1/summaries/tasks/'.$this->task->getKey())
        ->assertAccepted()
        ->assertJsonPath('id', $summary->getKey());
    Queue::assertNotPushed(GenerateTaskSummary::class);
});

it('prevents downloading a pending summary', function (): void {
    // Arrange a pending summary
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'pending',
        'active' => true,
        'snapshot_at' => now(),
    ]);

    // Act and assert the PDF is not yet available
    $this->getJson(
        '/api/v1/summaries/tasks/'.$summary->getKey().'/download',
    )->assertStatus(409);
});

it('submits a pending summary and queues monitoring', function (): void {
    // Arrange a pending summary and successful PDF submission
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'pending',
        'active' => true,
        'snapshot_at' => now(),
    ]);
    Http::fake([
        'api.pdf.co/v1/pdf/convert/from/html' => Http::response([
            'error' => false,
            'jobId' => 'job-1',
            'url' => 'https://example.com/output.pdf',
        ]),
    ]);

    // Act by running the queued generation job
    new GenerateTaskSummary($summary)->handle(app(PdfCoService::class));

    // Assert the summary is processing and the monitor is queued
    $summary->refresh();
    expect($summary->status)
        ->toBe('processing')
        ->and($summary->output_url)
        ->toBe('https://example.com/output.pdf');
    Queue::assertPushed(
        MonitorTaskSummary::class,
        fn ($job) => $job->summaryId === $summary->getKey(),
    );
});

it(
    'completes a processing summary after its task is deleted',
    function (): void {
        // Arrange a processing summary and a completed PDF
        $summary = TaskSummary::create([
            'task_id' => $this->task->getKey(),
            'detail' => 'simple',
            'status' => 'processing',
            'active' => true,
            'snapshot_at' => now(),
            'pdfco_job_id' => 'job-1',
            'output_url' => 'https://example.com/output.pdf',
        ]);
        $this->task->delete();
        Http::fake([
            'api.pdf.co/v1/job/check*' => Http::response([
                'error' => false,
                'status' => 'success',
            ]),
            'example.com/output.pdf' => Http::response('%PDF-1.7 test'),
        ]);

        // Act by running the monitor
        new MonitorTaskSummary($summary->getKey())->handle(
            app(PdfCoService::class),
        );

        // Assert the PDF is stored and the summary is completed
        $summary->refresh();
        expect($summary->status)->toBe('completed');
        Storage::disk('local')->assertExists($summary->file_path);
    },
);

it('downloads a completed summary', function (): void {
    // Arrange a completed summary and its stored PDF
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'completed',
        'active' => false,
        'snapshot_at' => now(),
        'file_path' => 'summary.pdf',
    ]);
    Storage::disk('local')->put('summary.pdf', '%PDF-1.7 test');

    // Act and assert the stored PDF is returned
    $this->get('/api/v1/summaries/tasks/'.$summary->getKey().'/download')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertStreamedContent('%PDF-1.7 test');
});

it('retains a failed record when submission fails', function (): void {
    // Arrange a pending summary and a failed PDF submission
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'pending',
        'active' => true,
        'snapshot_at' => now(),
    ]);
    Http::fake(['api.pdf.co/*' => Http::response(['error' => true], 500)]);
    $job = new GenerateTaskSummary($summary);

    // Run the job and simulate the queue calling its failure handler
    try {
        $job->handle(app(PdfCoService::class));
        $this->fail('Expected PDF submission to fail.');
    } catch (RequestException $exception) {
        $job->failed($exception);
    }

    // Assert the failed summary is retained and monitoring was not queued
    $summary->refresh();
    expect($summary->status)
        ->toBe('failed')
        ->and($summary->active)
        ->toBeFalse();
    Queue::assertNotPushed(MonitorTaskSummary::class);
});

it('prevents downloading a failed summary', function (): void {
    // Arrange a failed summary
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'failed',
        'active' => false,
        'snapshot_at' => now(),
    ]);

    // Act and assert the failed PDF cannot be downloaded
    $this->getJson(
        '/api/v1/summaries/tasks/'.$summary->getKey().'/download',
    )->assertStatus(409);
});

it('marks a summary failed when its status check fails', function (): void {
    // Arrange a processing summary and a failed status check
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'processing',
        'active' => true,
        'snapshot_at' => now(),
        'pdfco_job_id' => 'job-2',
        'output_url' => 'https://example.com/output.pdf',
    ]);
    Http::fake([
        'api.pdf.co/v1/job/check*' => Http::response(['error' => true], 500),
    ]);

    // Act by running the monitor
    new MonitorTaskSummary($summary->getKey())->handle(
        app(PdfCoService::class),
    );

    // Assert the summary is marked as failed
    expect($summary->fresh()->status)->toBe('failed');
});

it('retrieves the status of a summary', function (): void {
    // Arrange a completed summary
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'completed',
        'active' => false,
        'snapshot_at' => now(),
    ]);

    // Act and assert the current status is returned
    $this->getJson('/api/v1/summaries/tasks/'.$summary->getKey())
        ->assertOk()
        ->assertJsonPath('status', 'completed');
});

it('reports a missing completed pdf', function (): void {
    // Arrange a completed summary whose PDF is missing from storage
    $summary = TaskSummary::create([
        'task_id' => $this->task->getKey(),
        'detail' => 'simple',
        'status' => 'completed',
        'active' => false,
        'snapshot_at' => now(),
        'file_path' => 'missing.pdf',
    ]);

    // Assert the download reports that the PDF is unavailable
    $this->getJson(
        '/api/v1/summaries/tasks/'.$summary->getKey().'/download',
    )
        ->assertStatus(500)
        ->assertJsonPath(
            'message',
            'Sorry, this PDF is unavailable. Use the create summary endpoint to generate a new one.',
        );
});

it('requires authentication to request a summary', function (): void {
    // Send request without authorisation header to mimic an unauthenticated user
    $this->withHeaders([
        'Authorization' => '',
    ]);

    // Assert an unauthenticated request is rejected
    $this->postJson(
        '/api/v1/summaries/tasks/'.$this->task->getKey(),
    )->assertUnauthorized();
});
