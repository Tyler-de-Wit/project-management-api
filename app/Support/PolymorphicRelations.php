<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final class PolymorphicRelations
{
    public const ATTACHMENTABLE_PROJECT = "project";

    public const ATTACHMENTABLE_TASK = "task";

    public const ATTACHMENTABLE_MILESTONE = "milestone";

    public const COMMENTABLE_PROJECT = "project";

    public const COMMENTABLE_TASK = "task";

    public const USER = "user";

    public static function enforceMorphMap(): void
    {
        Relation::enforceMorphMap([
            ...self::attachmentables(),
            ...self::commentables(),
            self::USER => User::class,
        ]);
    }

    /** @return array<string, class-string<Model>> */
    public static function attachmentables(): array
    {
        return [
            self::ATTACHMENTABLE_TASK => Task::class,
            self::ATTACHMENTABLE_PROJECT => Project::class,
        ];
    }

    /** @return array<string, class-string<Model>> */
    public static function commentables(): array
    {
        return [
            self::COMMENTABLE_TASK => Task::class,
            self::COMMENTABLE_PROJECT => Project::class,
        ];
    }

    public static function normaliseAttachmentableType(?string $type): ?string
    {
        return self::normaliseType($type, self::attachmentables());
    }

    public static function normaliseCommentableType(?string $type): ?string
    {
        return self::normaliseType($type, self::commentables());
    }

    /** @return class-string<Model>|null */
    public static function classForAttachmentableAlias(string $alias): ?string
    {
        return self::attachmentables()[$alias] ?? null;
    }

    /** @return class-string<Model>|null */
    public static function classForCommentableAlias(string $alias): ?string
    {
        return self::commentables()[$alias] ?? null;
    }

    public static function findAttachmentable(string $alias, string $id): ?Model
    {
        $class = self::classForAttachmentableAlias($alias);

        return $class === null ? null : $class::query()->find($id);
    }

    public static function findCommentable(string $alias, string $id): ?Model
    {
        $class = self::classForCommentableAlias($alias);

        return $class === null ? null : $class::query()->find($id);
    }

    /** @param array<string, class-string<Model>> $allowedTypes */
    private static function normaliseType(
        ?string $type,
        array $allowedTypes,
    ): ?string {
        if ($type === null) {
            return null;
        }

        $normalised = mb_strtolower($type);

        foreach ($allowedTypes as $alias => $class) {
            if (
                $normalised === $alias ||
                $normalised === $alias . "s" ||
                $normalised === mb_strtolower($class) ||
                $normalised === mb_strtolower(class_basename($class))
            ) {
                return $alias;
            }
        }

        return null;
    }
}
