<?php

declare(strict_types=1);

namespace App\Jobs\Tags;

use App\Http\Payloads\Tags\NewTag;
use App\Models\Tag;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateTag implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Tag $tag,
        public readonly NewTag $payload,
    ) {}

    public function handle(): Tag
    {
        $this->tag->update($this->payload->toArray());

        return $this->tag->refresh();
    }
}
