<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Milestones\StoreController;
use App\Http\Api\Resources\MilestoneResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Milestone;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all milestones
Route::get("/", function () {
    $milestones = Pagination::simple(Milestone::query()->with(["project"]));

    return new PaginatedCollectionResponse(
        data: MilestoneResource::collection($milestones),
    );
})->name("index");

// Create a new milestone
Route::post("/", StoreController::class)->name("store");
