<?php

declare(strict_types=1);

namespace App\Http\Payloads\Attachments;

final readonly class SyncAttachments
{
    public function __construct(public array $attachmentIds) {}

    /**
     * @return array{attachment_ids: array}
     */
    public function toArray(): array
    {
        return [
            'attachment_ids' => $this->attachmentIds,
        ];
    }
}
