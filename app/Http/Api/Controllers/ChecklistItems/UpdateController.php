<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\ChecklistItems;

use App\Http\Api\Requests\ChecklistItems\UpdateChecklistItemRequest;
use App\Http\Api\Responses\MessageResponse;
use App\Jobs\ChecklistItems\UpdateChecklistItem;
use App\Models\ChecklistItem;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class UpdateController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(
        UpdateChecklistItemRequest $request,
        ChecklistItem $checklistItem,
    ): MessageResponse {
        defer(
            callback: fn () => $this->bus->dispatch(
                new UpdateChecklistItem(
                    checklistItem: $checklistItem,
                    payload: $request->payload($checklistItem),
                ),
            ),
            name: 'update-checklist-item',
        );

        return new MessageResponse(
            'Checklist Item update accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
