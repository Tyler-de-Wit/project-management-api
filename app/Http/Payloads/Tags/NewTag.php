<?php

declare(strict_types=1);

namespace App\Http\Payloads\Tags;

final readonly class NewTag
{
    public function __construct(public string $name, public string $color) {}

    /**
     * @return array{
     *     name: string,
     *     color: string,
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'color' => $this->color,
        ];
    }
}
