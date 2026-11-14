<?php

declare(strict_types=1);

use App\Jobs\Milestones\CreateNewMilestone;
use App\Jobs\Milestones\UpdateMilestone;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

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

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a milestone fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/milestones", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewMilestone::class);
    },
);

it(
    "fails a request when data to update a milestone fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson("/api/v1/milestones/" . $this->milestone->getKey(), [
            "title" => 1,
            "description" => 2,
            "due_date" => 3,
            "completed_at" => 4,
            "project_id" => 5,
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateMilestone::class);
    },
);

it(
    "fails to retrieve an existing milestone that doesn't exist",
    function (): void {
        // Act and Assert that the HTTP response was 404
        $this->getJson(
            "/api/v1/milestones/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->putJson(
            "/api/v1/milestones/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->deleteJson(
            "/api/v1/milestones/" . $this->nonExistentUlid,
        )->assertNotFound();
    },
);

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
