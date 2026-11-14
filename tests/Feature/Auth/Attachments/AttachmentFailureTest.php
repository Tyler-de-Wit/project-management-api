<?php

declare(strict_types=1);

use App\Jobs\Attachments\CreateNewAttachment;
use App\Jobs\Attachments\UpdateAttachment;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user, task and a attachment for the tests to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->attachment = Attachment::factory()->create([
        "path" => "/attachments/task-spec.pdf",
        "attachmentable_id" => $this->task->id,
        "attachmentable_type" => "task",
        "uploaded_by" => $this->user->id,
        "disk" => "s3",
        "original_name" => "task-spec.pdf",
        "mime_type" => "application/pdf",
        "size" => 274984,
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a attachment fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/attachments", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewAttachment::class);
    },
);

it(
    "fails a request when data to update a attachment fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->patchJson("/api/v1/attachments/" . $this->attachment->getKey(), [
            "path" => 1,
            "attachmentable_id" => 2,
            "attachmentable_type" => 3,
            "uploaded_by" => 4,
            "disk" => 5,
            "original_name" => 6,
            "mime_type" => 7,
            "size" => "8",
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateAttachment::class);
    },
);

it(
    "fails to retrieve an existing attachment that doesn't exist",
    function (): void {
        // Act and Assert that the HTTP response was 404
        $this->getJson(
            "/api/v1/attachments/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->patchJson(
            "/api/v1/attachments/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->deleteJson(
            "/api/v1/attachments/" . $this->nonExistentUlid,
        )->assertNotFound();
    },
);

it(
    "requires a Sanctum-authenticated user to view a attachment",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/attachments/" . $this->attachment->getKey(),
        )->assertUnauthorized();
    },
);
