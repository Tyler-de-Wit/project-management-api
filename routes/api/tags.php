<?php

declare(strict_types=1);

use App\Http\Api\Resources\TagResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Tag;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all tags
Route::get("/", function () {
    $tags = Pagination::simple(Tag::query());

    return new PaginatedCollectionResponse(
        data: TagResource::collection($tags),
    );
})->name("index");
