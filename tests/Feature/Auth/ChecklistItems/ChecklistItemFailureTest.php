<?php

declare(strict_types=1);

use App\Jobs\ChecklistItems\CreateNewChecklistItem;
use App\Jobs\ChecklistItems\UpdateChecklistItem;
use App\Models\ChecklistItem;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user, task and a checklist item for the tests to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->checklistItem = ChecklistItem::factory()->create([
        "label" => "Original Checklist Item",
        "completed" => 1,
        "task_id" => $this->task->id,
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a checklist item fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/checklist-items", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewChecklistItem::class);
    },
);

it(
    "fails a request when data to update a checklist item fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson(
            "/api/v1/checklist-items/" . $this->checklistItem->getKey(),
            [
                "label" => 1,
                "completed" => 2,
                "task_id" => 3,
            ],
        )->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateChecklistItem::class);
    },
);

it(
    "fails to retrieve an existing checklist item that doesn't exist",
    function (): void {
        // Act and Assert that the HTTP response was 404
        $this->getJson(
            "/api/v1/checklist-items/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->putJson(
            "/api/v1/checklist-items/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->deleteJson(
            "/api/v1/checklist-items/" . $this->nonExistentUlid,
        )->assertNotFound();
    },
);

it(
    "requires a Sanctum-authenticated user to view a checklist item",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/checklist-items/" . $this->checklistItem->getKey(),
        )->assertUnauthorized();
    },
);
