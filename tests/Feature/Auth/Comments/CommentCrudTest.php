<?php

declare(strict_types=1);

use App\Jobs\Comments\CreateNewComment;
use App\Jobs\Comments\DeleteComment;
use App\Jobs\Comments\UpdateComment;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, task, project and a comment for the tests to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->project = Project::factory()->create();
    $this->comment = Comment::factory()->create([
        "user_id" => $this->user->id,
        "commentable_id" => $this->task->id,
        "commentable_type" => "task",
        "content" => "Content for original comment",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to create a comment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/comments", [
        "user_id" => $this->user->id,
        "commentable_id" => $this->project->id,
        "commentable_type" => "project",
        "content" => "Content for new comment",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewComment::class);
});

it("retrieves an existing comment", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson("/api/v1/comments/" . $this->comment->getKey())->assertOk();

    // Assert that the comment exists in the database
    expect(
        Comment::query()->whereKey($this->comment->getKey())->exists(),
    )->toBeTrue();
});

it("accepts a request to update a comment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/comments/" . $this->comment->getKey(), [
        "user_id" => $this->user->id,
        "commentable_id" => $this->task->id,
        "commentable_type" => "task",
        "content" => "Content for updated comment",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateComment::class);
});

it("accepts a request to delete a comment", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/comments/" . $this->comment->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteComment::class);
});

it(
    "requires a Sanctum-authenticated user to view a comment",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/comments/" . $this->comment->getKey(),
        )->assertUnauthorized();
    },
);
