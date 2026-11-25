<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Tags;

use App\Http\Api\Requests\Tags\StoreTagRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Tags\CreateNewTag;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class StoreController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(StoreTagRequest $request): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                command: new CreateNewTag(payload: $request->payload()),
            ),
            name: 'create-new-tag',
        );

        return new MessageResponse(
            message: 'We have accepted your request.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
