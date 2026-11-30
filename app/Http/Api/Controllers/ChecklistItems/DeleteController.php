<?php

declare(strict_types=1);

namespace App\Http\Api\Controllers\ChecklistItems;

use App\Http\Api\Responses\MessageResponse;
use App\Jobs\ChecklistItems\DeleteChecklistItem;
use App\Models\ChecklistItem;
use Illuminate\Contracts\Bus\Dispatcher;
use Symfony\Component\HttpFoundation\Response;

use function Illuminate\Support\defer;

final readonly class DeleteController
{
    public function __construct(private Dispatcher $bus) {}

    public function __invoke(ChecklistItem $checklistItem): MessageResponse
    {
        defer(
            callback: fn () => $this->bus->dispatch(
                new DeleteChecklistItem(checklistItem: $checklistItem),
            ),
            name: 'delete-checklist-item',
        );

        return new MessageResponse(
            'Checklist Item delete accepted.',
            Response::HTTP_ACCEPTED,
        );
    }
}
