<?php

declare(strict_types=1);

use App\Http\Api\Resources\CommentResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Comment;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all comments
Route::get("/", function () {
    $comments = Pagination::simple(Comment::query()->with(["user"]));

    return new PaginatedCollectionResponse(
        data: CommentResource::collection($comments),
    );
})->name("index");
