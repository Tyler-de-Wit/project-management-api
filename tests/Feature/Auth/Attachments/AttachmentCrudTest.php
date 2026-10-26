<?php

declare(strict_types=1);

use App\Jobs\Attachments\CreateNewAttachment;
use App\Jobs\Attachments\DeleteAttachment;
use App\Jobs\Attachments\UpdateAttachment;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, task and a attachment for the tests to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->attachment = Attachment::factory()->create([
        "file_path" => "/attachments/task-spec.pdf",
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
});

it("accepts a request to create a attachment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/attachments", [
        "file_path" => "/attachments/new-task-spec.pdf",
        "attachmentable_id" => $this->task->id,
        "attachmentable_type" => "task",
        "uploaded_by" => $this->user->id,
        "disk" => "s3",
        "original_name" => "new-task-spec.pdf",
        "mime_type" => "application/pdf",
        "size" => 198465,
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewAttachment::class);
});

it("retrieves an existing attachment", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson(
        "/api/v1/attachments/" . $this->attachment->getKey(),
    )->assertOk();

    // Assert that the attachment exists in the database
    expect(
        Attachment::query()->whereKey($this->attachment->getKey())->exists(),
    )->toBeTrue();
});

it("accepts a request to update a attachment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/attachments/" . $this->attachment->getKey(), [
        "file_path" => "/attachments/updated-task-spec.pdf",
        "attachmentable_id" => $this->task->id,
        "attachmentable_type" => "task",
        "uploaded_by" => $this->user->id,
        "disk" => "s3",
        "original_name" => "updated-task-spec.pdf",
        "mime_type" => "application/pdf",
        "size" => 173856,
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateAttachment::class);
});

it("accepts a request to delete a attachment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/attachments/" . $this->attachment->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteAttachment::class);
});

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
