<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Tags;

use App\Http\Api\Requests\Tags\SyncTagRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Tags\SyncTaskTags;
use App\Models\Task;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class SyncController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        SyncTagRequest $request,
        Task $task,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatchSync(
                new SyncTaskTags(task: $task, payload: $request->payload($task)),
            ),
            name: 'sync-tags',
        );

        return new MessageResponse(
            'Task Tag sync accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
