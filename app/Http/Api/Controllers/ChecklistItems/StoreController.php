<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\ChecklistItems;

use App\Http\Api\Requests\ChecklistItems\StoreChecklistItemRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\ChecklistItems\CreateNewChecklistItem;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class StoreController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        StoreChecklistItemRequest $request,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                command: new CreateNewChecklistItem(
                    payload: $request->payload(),
                ),
            ),
            name: 'create-new-checklist-item',
        );

        return new MessageResponse(
            message: 'We have accepted your request.',
            status: Response::HTTP_ACCEPTED,
        );
    }
}
