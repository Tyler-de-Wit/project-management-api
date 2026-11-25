<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Milestones;

use App\Http\Api\Requests\Milestones\StoreMilestoneRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Milestones\CreateNewMilestone;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class StoreController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(StoreMilestoneRequest $request): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                command: new CreateNewMilestone(payload: $request->payload()),
            ),
            name: 'create-new-milestone',
        );

        return new MessageResponse(
            message: 'We have accepted your request.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
