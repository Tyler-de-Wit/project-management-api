<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Projects;

use App\Http\Api\Requests\Projects\StoreProjectRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Projects\CreateNewProject;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class StoreController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(StoreProjectRequest $request): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                command: new CreateNewProject(payload: $request->payload()),
            ),
            name: 'create-new-project',
        );

        return new MessageResponse(
            message: 'We have accepted your request.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
