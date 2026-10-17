<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Comments\DeleteController;
use App\Http\Api\Controllers\Comments\ShowController;
use App\Http\Api\Controllers\Comments\UpdateController;
use App\Http\Api\Controllers\Comments\StoreController;
use App\Http\Api\Resources\CommentResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all comments
Route::get("/", function () {
    $comments = Pagination::simple(Comment::query()->with(["user"]));

    return new PaginatedCollectionResponse(
        data: CommentResource::collection($comments),
    );
})->name("index");

// Get all of a project's comments
Route::get("/projects/{project}", function (Project $project) {
    $query = $project
        ->comments()
        ->with(["user"])
        ->getQuery();

    $comments = Pagination::simple($query);

    return new PaginatedCollectionResponse(
        data: CommentResource::collection($comments),
    );
})
    ->whereUlid("project")
    ->name("project.comments");

// Get all of a task's comments
Route::get("/tasks/{task}", function (Task $task) {
    $query = $task
        ->comments()
        ->with(["user"])
        ->getQuery();

    $comments = Pagination::simple($query);

    return new PaginatedCollectionResponse(
        data: CommentResource::collection($comments),
    );
})
    ->whereUlid("task")
    ->name("task.comments");

// Create a new comment
Route::post("/", StoreController::class)->name("store");

// Edit a comment
Route::put("/{comment}", UpdateController::class)
    ->whereUlid("comment")
    ->name("update");

// Get a single comment
Route::get("/{comment}", ShowController::class)
    ->whereUlid("comment")
    ->name("show");

// Delete a comment
Route::delete("/{comment}", DeleteController::class)
    ->whereUlid("comment")
    ->name("delete");
