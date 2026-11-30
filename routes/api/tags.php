<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Tags\DeleteController;
use App\Http\Api\Controllers\Tags\ShowController;
use App\Http\Api\Controllers\Tags\StoreController;
use App\Http\Api\Controllers\Tags\UpdateController;
use App\Http\Api\Resources\TagResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Tag;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all tags
Route::get('/', function () {
    $tags = Pagination::simple(Tag::query());

    return new PaginatedCollectionResponse(
        data: TagResource::collection($tags),
    );
})->name('index');

// Create a new tag
Route::post('/', StoreController::class)->name('store');

// Edit a tag
Route::put('/{tag}', UpdateController::class)->whereUlid('tag')->name('update');

// Get a single tag
Route::get('/{tag}', ShowController::class)->whereUlid('tag')->name('show');

// Delete a tag
Route::delete('/{tag}', DeleteController::class)
    ->whereUlid('tag')
    ->name('delete');
