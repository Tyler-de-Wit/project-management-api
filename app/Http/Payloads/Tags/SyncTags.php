<?php

declare(strict_types=1);

namespace App\Http\Payloads\Tags;

final readonly class SyncTags
{
    public function __construct(public array $tagIds) {}

    /**
     * @return array{
     *     tag_ids: array,
     *     color: string,
     * }
     */
    public function toArray(): array
    {
        return [
            'tag_ids' => $this->tagIds,
        ];
    }
}
