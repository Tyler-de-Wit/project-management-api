<?php

declare(strict_types=1);

use App\Http\Api\Resources\UserResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\User;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

Route::get('/', static function (): PaginatedCollectionResponse {
    $users = Pagination::simple(User::query());

    return new PaginatedCollectionResponse(
        data: UserResource::collection($users),
    );
});
