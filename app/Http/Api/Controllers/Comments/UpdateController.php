<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Comments;

use App\Http\Api\Requests\Comments\UpdateCommentRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Comments\UpdateComment;
use App\Models\Comment;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class UpdateController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        UpdateCommentRequest $request,
        Comment $comment,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new UpdateComment(
                    comment: $comment,
                    payload: $request->payload($comment),
                ),
            ),
            name: 'update-comment',
        );

        return new MessageResponse(
            message: 'Comment update accepted.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
