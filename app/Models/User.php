<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\WorkspaceContext;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use MongoDB\Laravel\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    protected $connection = 'mongodb';

    protected $table = 'users';

    protected static function booted(): void
    {
        self::creating(static function (User $user): void {
            $user->workspace_id ??= app(WorkspaceContext::class)->id();
            if (! is_string($user->workspace_id) || ! Workspace::query()->whereKey($user->workspace_id)->exists()) {
                throw new \LogicException('A valid workspace is required for every user.');
            }
        });
        self::updating(static function (User $user): void {
            if ($user->isDirty('workspace_id')) {
                throw new \LogicException('Workspace membership cannot be changed through a user update.');
            }
        });
    }

    /**
     * Get the workspace that the user belongs to.
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id', '_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get all tasks that belong to a user.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to', '_id');
    }

    /**
     * Get all comments that belong to a user.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
