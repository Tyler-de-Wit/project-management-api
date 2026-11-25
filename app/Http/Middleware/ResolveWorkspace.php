<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        /**
         * Clear the workspace context for each request to avoid leaking state between requests.
         */
        $context = app(WorkspaceContext::class);
        $context->set(null);

        /**
         * Get the workspace id from the request header.
         */
        $id = $request->header('X-Workspace');

        /**
         * Abort if the workspace id isn't a string or doesn't match the expected format.
         */
        abort_unless(is_string($id) && preg_match('/^workspace-[a-zA-Z0-9-]+$/D', $id), 400, 'A valid X-Workspace header is required.');

        /**
         * Abort if the workspace id doesn't exist in the database.
         */
        abort_unless(Workspace::query()->whereKey($id)->exists(), 403, 'Workspace access denied.');

        /**
         * Abort the login request if the user is not authenticated or doesn't belong to the workspace.
         */
        if (! $request->is('api/v1/auth/login')) {
            abort_unless($request->user() && $request->user()->workspace_id === $id, 403, 'Workspace access denied.');
        }

        /**
         * Set the workspace context for the current request.
         */
        $context->set($id);

        /**
         * Continue processing the request.
         */
        return $next($request);
    }
}
