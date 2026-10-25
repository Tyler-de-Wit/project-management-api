<?php

declare(strict_types=1);

use App\Jobs\Tags\SyncTaskTags;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, project, task and tags for the test to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->task = Task::factory()->create([
        "user_id" => $this->user->id,
        "project_id" => $this->project->id,
        "name" => "Original task",
        "status" => "todo",
    ]);
    $this->tag1 = Tag::factory()->create();
    $this->tag2 = Tag::factory()->create();

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to sync a task's tags", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/tasks/" . $this->task->getKey() . "/tags", [
        "tag_ids" => [$this->tag1->getKey(), $this->tag2->getKey()],
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(SyncTaskTags::class);
});
