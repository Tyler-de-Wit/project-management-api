<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Milestones;

use App\Http\Api\Requests\Milestones\UpdateMilestoneRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Milestones\UpdateMilestone;
use App\Models\Milestone;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class UpdateController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        UpdateMilestoneRequest $request,
        Milestone $milestone,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new UpdateMilestone(
                    milestone: $milestone,
                    payload: $request->payload($milestone),
                ),
            ),
            name: 'update-milestone',
        );

        return new MessageResponse(
            'Milestone update accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
