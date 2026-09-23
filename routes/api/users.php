<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Support\Pagination;
use App\Models\User;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Http\Api\Resources\UserResource;

Route::get("/", static function (): PaginatedCollectionResponse {
    $users = Pagination::simple(User::query());

    return new PaginatedCollectionResponse(
        data: UserResource::collection($users),
    );
});
