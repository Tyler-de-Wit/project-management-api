<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Tags;

use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Tags\DeleteTag;
use App\Models\Tag;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class DeleteController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(Tag $tag): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(new DeleteTag(tag: $tag)),
            name: 'delete-tag',
        );

        return new MessageResponse(
            'Tag delete accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
