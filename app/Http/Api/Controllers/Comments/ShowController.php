<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Comments;

use App\Http\Api\Resources\CommentResource;
use App\Models\Comment;

final readonly class ShowController
{
    public function __invoke(Comment $comment): CommentResource
    {
        $comment->load(['commentable', 'user']);

        return new CommentResource($comment);
    }
}
