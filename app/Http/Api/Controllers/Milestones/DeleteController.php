<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Milestones;

use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Milestones\DeleteMilestone;
use App\Models\Milestone;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class DeleteController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(Milestone $milestone): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                new DeleteMilestone(milestone: $milestone),
            ),
            name: 'delete-milestone',
        );

        return new MessageResponse(
            'Milestone delete accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
