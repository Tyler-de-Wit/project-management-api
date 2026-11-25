<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use LogicException;

final class WorkspaceContext
{
    private ?string $id = null;

    public function set(?string $id): void
    {
        $this->id = $id;
    }

    public function id(): ?string
    {
        return $this->id;
    }

    /**
     * @throws LogicException
     */
    public function idOrFail(): string
    {
        return $this->id ?? throw new LogicException('Workspace context is required.');
    }

    /**
     * Carry the current workspace into queued jobs and restore it afterwards.
     */
    public static function registerQueueHandling(): void
    {
        // Store the current workspace in each queued job's payload
        Queue::createPayloadUsing(static fn () => [
            'workspace_id' => app(self::class)->id(),
        ]);

        // Keep a stack so nested jobs restore their caller's workspace
        $previousWorkspaces = [];

        Event::listen(JobProcessing::class, static function (JobProcessing $event) use (&$previousWorkspaces): void {
            $context = app(self::class);
            $previousWorkspaces[] = $context->id();

            // Set the workspace before the job and its models are processed
            $payload = $event->job->payload();
            $context->set($payload['workspace_id'] ?? null);

            // Application jobs must not run without a workspace
            if (str_starts_with($payload['displayName'] ?? '', 'App\\Jobs\\')) {
                $context->idOrFail();
            }
        });

        // Restore the caller's context after each successful or failed attempt
        Event::listen(JobAttempted::class, static function () use (&$previousWorkspaces): void {
            app(self::class)->set(array_pop($previousWorkspaces));
        });
    }
}
