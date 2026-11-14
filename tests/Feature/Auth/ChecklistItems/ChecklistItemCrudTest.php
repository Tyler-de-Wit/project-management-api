<?php

declare(strict_types=1);

use App\Jobs\ChecklistItems\CreateNewChecklistItem;
use App\Jobs\ChecklistItems\DeleteChecklistItem;
use App\Jobs\ChecklistItems\UpdateChecklistItem;
use App\Models\ChecklistItem;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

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
});

it("accepts a request to create a checklist item", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/checklist-items", [
        "label" => "New Checklist Item",
        "completed" => 1,
        "task_id" => $this->task->id,
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewChecklistItem::class);
});

it("retrieves a list of checklist items", function (): void {
    // Arrange multiple checklist items for the test to use
    ChecklistItem::factory()->count(2)->create();

    // Act and Assert that the HTTP response was 200
    $response = $this->getJson("/api/v1/checklist-items")->assertOk();

    // Assert that the response has more than 1 resource
    $this->assertGreaterThan(1, count($response->json()));
});

it("retrieves an existing checklist item", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson(
        "/api/v1/checklist-items/" . $this->checklistItem->getKey(),
    )->assertOk();

    // Assert that the checklist item exists in the database
    expect(
        ChecklistItem::query()
            ->whereKey($this->checklistItem->getKey())
            ->exists(),
    )->toBeTrue();
});

it("accepts a request to update a checklist item", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson(
        "/api/v1/checklist-items/" . $this->checklistItem->getKey(),
        [
            "label" => "Updated Checklist Item",
            "completed" => 0,
            "task_id" => $this->task->id,
        ],
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateChecklistItem::class);
});

it("accepts a request to delete a checklist item", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/checklist-items/" . $this->checklistItem->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteChecklistItem::class);
});
