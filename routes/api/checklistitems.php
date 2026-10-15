<?php

declare(strict_types=1);

use App\Http\Api\Controllers\ChecklistItems\UpdateController;
use App\Http\Api\Controllers\ChecklistItems\StoreController;
use App\Http\Api\Resources\ChecklistItemResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\ChecklistItem;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all checklist items
Route::get("/", function () {
    $checklistItems = Pagination::simple(
        ChecklistItem::query()->with(["task"]),
    );

    return new PaginatedCollectionResponse(
        data: ChecklistItemResource::collection($checklistItems),
    );
})->name("index");

// Create a new checklist item
Route::post("/", StoreController::class)->name("store");

// Edit a checklist item
Route::put("/{checklist-item}", UpdateController::class)
    ->whereUlid("checklist-item")
    ->name("update");
