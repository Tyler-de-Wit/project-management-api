<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Tags;

use App\Http\Api\Requests\Tags\UpdateTagRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Tags\UpdateTag;
use App\Models\Tag;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class UpdateController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        UpdateTagRequest $request,
        Tag $tag,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new UpdateTag(tag: $tag, payload: $request->payload($tag)),
            ),
            name: 'update-tag',
        );

        return new MessageResponse(
            'Tag update accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
