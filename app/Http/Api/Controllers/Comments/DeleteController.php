<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Comments;

use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Comments\DeleteComment;
use App\Models\Comment;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class DeleteController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(Comment $comment): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                new DeleteComment(comment: $comment),
            ),
            name: 'delete-comment',
        );

        return new MessageResponse(
            message: 'Comment delete accepted.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
