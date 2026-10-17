<?php

declare(strict_types=1);

namespace App\Jobs\Tags;

use App\Http\Payloads\Tags\NewTag;
use App\Models\Tag;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CreateNewTag implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewTag $payload) {}

    public function handle(): Tag
    {
        $tag = Tag::query()->create($this->payload->toArray());

        return $tag;
    }
}
