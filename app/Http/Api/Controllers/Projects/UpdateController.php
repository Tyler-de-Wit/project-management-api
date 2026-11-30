<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Projects;

use App\Http\Api\Requests\Projects\UpdateProjectRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Projects\UpdateProject;
use App\Models\Project;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class UpdateController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        UpdateProjectRequest $request,
        Project $project,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new UpdateProject(
                    project: $project,
                    payload: $request->payload($project),
                ),
            ),
            name: 'update-project',
        );

        return new MessageResponse(
            'Project update accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
