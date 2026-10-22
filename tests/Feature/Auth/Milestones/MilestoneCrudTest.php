<?php

declare(strict_types=1);

use App\Jobs\Milestones\CreateNewMilestone;
use App\Jobs\Milestones\DeleteMilestone;
use App\Jobs\Milestones\UpdateMilestone;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, project and a milestone for the tests to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->milestone = Milestone::factory()->create([
        "title" => "Original Milestone",
        "description" => "Description for original milestone",
        "due_date" => "2026-12-12",
        "completed_at" => "2026-11-11",
        "project_id" => $this->project->id,
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to create a milestone", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/milestones", [
        "title" => "New Milestone",
        "description" => "Description for new milestone",
        "due_date" => "2026-10-10",
        "completed_at" => "2026-09-09",
        "project_id" => $this->project->id,
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewMilestone::class);
});

it("retrieves an existing milestone", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson(
        "/api/v1/milestones/" . $this->milestone->getKey(),
    )->assertOk();

    // Assert that the milestone exists in the database
    expect(
        Milestone::query()->whereKey($this->milestone->getKey())->exists(),
    )->toBeTrue();
});

it("accepts a request to update a milestone", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/milestones/" . $this->milestone->getKey(), [
        "title" => "Updated Milestone",
        "description" => "Description for updated milestone",
        "due_date" => "2026-08-08",
        "completed_at" => "2026-07-07",
        "project_id" => $this->project->id,
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateMilestone::class);
});

it("accepts a request to delete a milestone", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/milestones/" . $this->milestone->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteMilestone::class);
});

it(
    "requires a Sanctum-authenticated user to view a milestone",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/milestones/" . $this->milestone->getKey(),
        )->assertUnauthorized();
    },
);
