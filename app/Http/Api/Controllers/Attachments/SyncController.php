<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\Attachments;

use App\Http\Api\Requests\Attachments\SyncAttachmentRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\Attachments\SyncTaskAttachments;
use App\Models\Task;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class SyncController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        SyncAttachmentRequest $request,
        Task $task,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new SyncTaskAttachments(task: $task, payload: $request->payload($task)),
            ),
            name: 'sync-attachments',
        );

        return new MessageResponse(
            'Task Attachment sync accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
