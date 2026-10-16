<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Milestones\DeleteController;
use App\Http\Api\Controllers\Milestones\ShowController;
use App\Http\Api\Controllers\Milestones\UpdateController;
use App\Http\Api\Controllers\Milestones\StoreController;
use App\Http\Api\Resources\MilestoneResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Milestone;
use App\Models\Project;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all milestones
Route::get("/", function () {
    $milestones = Pagination::simple(Milestone::query()->with(["project"]));

    return new PaginatedCollectionResponse(
        data: MilestoneResource::collection($milestones),
    );
})->name("index");

// Get all of a project's milestones
Route::get("/projects/{project}", function (Project $project) {
    $milestones = $project->milestones()->get();

    return new PaginatedCollectionResponse(
        data: MilestoneResource::collection($milestones),
    );
})
    ->whereUlid("project")
    ->name("project.milestones");

// Create a new milestone
Route::post("/", StoreController::class)->name("store");

// Edit a milestone
Route::put("/{milestone}", UpdateController::class)
    ->whereUlid("milestone")
    ->name("update");

// Get a single milestone
Route::get("/{milestone}", ShowController::class)
    ->whereUlid("milestone")
    ->name("show");

// Delete a milestone
Route::delete("/{milestone}", DeleteController::class)
    ->whereUlid("milestone")
    ->name("delete");
