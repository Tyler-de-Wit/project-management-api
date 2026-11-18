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
    // Model aliases
    public const ATTACHMENTABLE_PROJECT = "project";

    public const ATTACHMENTABLE_TASK = "task";

    public const ATTACHMENTABLE_MILESTONE = "milestone";

    public const COMMENTABLE_PROJECT = "project";

    public const COMMENTABLE_TASK = "task";

    public const USER = "user";

    /**
     * Resolve the aliases to their corresponding Eloquent model
     * (prevents the fully qualified class name from being stored as the type)
     */
    public static function enforceMorphMap(): void
    {
        Relation::enforceMorphMap([
            ...self::attachmentables(),
            ...self::commentables(),
            self::USER => User::class,
        ]);
    }

    /**
     * Return all the models that can have attachments
     *
     * @return array<string, class-string<Model>>
     * */
    public static function attachmentables(): array
    {
        return [
            self::ATTACHMENTABLE_TASK => Task::class,
            self::ATTACHMENTABLE_PROJECT => Project::class,
        ];
    }

    /**
     * Return all the models that can have comments
     *
     * @return array<string, class-string<Model>>
     * */
    public static function commentables(): array
    {
        return [
            self::COMMENTABLE_TASK => Task::class,
            self::COMMENTABLE_PROJECT => Project::class,
        ];
    }

    /**
     * Convert the supplied type into an attachment alias
     */
    public static function normaliseAttachmentableType(?string $type): ?string
    {
        return self::normaliseType($type, self::attachmentables());
    }

    /**
     * Convert the supplied type into an comment alias
     */
    public static function normaliseCommentableType(?string $type): ?string
    {
        return self::normaliseType($type, self::commentables());
    }

    /**
     * Convert the alias to the corresponding model class
     *
     * @return class-string<Model>|null
     * */
    public static function classForAttachmentableAlias(string $alias): ?string
    {
        return self::attachmentables()[$alias] ?? null;
    }

    /**
     * Convert the alias to the corresponding model class
     *
     * @return class-string<Model>|null
     * */
    public static function classForCommentableAlias(string $alias): ?string
    {
        return self::commentables()[$alias] ?? null;
    }

    /**
     * Find attachmentable model from it's alias and id
     */
    public static function findAttachmentable(string $alias, string $id): ?Model
    {
        // Get the model class
        $class = self::classForAttachmentableAlias($alias);

        // Check if model exists in mapping and if it does get it
        return $class === null ? null : $class::query()->find($id);
    }

    /**
     * Find commentable model from it's alias and id
     */
    public static function findCommentable(string $alias, string $id): ?Model
    {
        // Get the model class
        $class = self::classForCommentableAlias($alias);

        // Check if model exists in mapping and if it does get it
        return $class === null ? null : $class::query()->find($id);
    }

    /** @param array<string, class-string<Model>> $allowedTypes */
    private static function normaliseType(
        ?string $type,
        array $allowedTypes,
    ): ?string {
        // If supplied type is null then return null
        if ($type === null) {
            return null;
        }

        // Convert supplied type to lowercase
        $normalised = mb_strtolower($type);

        // Loop through allowed types and return the alias if the type matches one of the alias's formats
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

        // If the type doesn't match any of the alias's formats then return null
        return null;
    }
}
