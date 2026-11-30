<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Comments;

use App\Http\Api\Requests\Comments\StoreCommentRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Comments\CreateNewComment;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class StoreController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(StoreCommentRequest $request): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                command: new CreateNewComment(payload: $request->payload()),
            ),
            name: 'create-new-comment',
        );

        return new MessageResponse(
            message: 'We have accepted your request.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
