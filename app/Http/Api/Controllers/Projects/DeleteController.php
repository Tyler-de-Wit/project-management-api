<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Projects;

use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Projects\DeleteProject;
use App\Models\Project;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class DeleteController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(Project $project): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                new DeleteProject(project: $project),
            ),
            name: 'delete-project',
        );

        return new MessageResponse(
            'Project delete accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
