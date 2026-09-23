<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Projects\StoreController;
use App\Http\Api\Resources\ProjectResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Project;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

Route::get("/", function () {
    $projects = Pagination::simple(Project::query());

    return new PaginatedCollectionResponse(
        data: ProjectResource::collection($projects),
    );
})->name("index");

Route::post("/", StoreController::class)->name("store");
