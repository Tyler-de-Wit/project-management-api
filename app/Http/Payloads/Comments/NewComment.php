<?php

declare(strict_types=1);

namespace App\Http\Payloads\Comments;

final readonly class NewComment
{
    public function __construct(
        public string $userId,
        public string $commentableId,
        public string $commentableType,
        public string $content,
    ) {}

    /**
     * @return array{
     *     user_id: string,
     *     commentable_id: string,
     *     commentable_type: string,
     *     content: string,
     * }
     */
    public function toArray(): array
    {
        return [
            "user_id" => $this->userId,
            "commentable_id" => $this->commentableId,
            "commentable_type" => $this->commentableType,
            "content" => $this->content,
        ];
    }
}
