<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Task Summary</title>
    <style>
        @page {
            margin: 30px;
        }

        {!! file_get_contents(resource_path('css/task-summary.css')) !!}
    </style>
</head>

<body>
    @php
        $status = (string) ($task->status instanceof \BackedEnum
            ? $task->status->value
            : $task->status);

        $statusClass = match (strtolower(str_replace([' ', '-'], '_', $status))) {
            'completed', 'done' => 'badge-success',
            'in_progress', 'active' => 'badge-info',
            'pending', 'todo' => 'badge-warning',
            'cancelled', 'overdue', 'blocked' => 'badge-danger',
            default => 'badge-neutral',
        };
    @endphp

    {{-- Report Header --}}
    <header class="report-header">
        <p class="report-label">
            Project Management / Report
        </p>
        <h1>Task Summary</h1>
        <p class="report-meta">
            Snapshot: {{ $summary->snapshot_at->toIso8601String() }}
        </p>
        <p class="report-meta">
            Summary type: {{ ucfirst($detail) }}
        </p>
    </header>

    {{-- Task Overview --}}
    <section class="card card-blue card-compact">
        <div class="card-header">
            <h2>Task Overview</h2>
        </div>
        <div class="card-body">
            <h3 class="task-name">
                {{ $task->name }}
            </h3>
            <table class="columns">
                <tr>
                    <td class="column-left">
                        <dl>
                            <dt>Status</dt>
                            <dd>
                                <span class="badge {{ $statusClass }}">
                                    {{ \Illuminate\Support\Str::headline($status) }}
                                </span>
                            </dd>
                        </dl>
                    </td>
                    <td class="column-right">
                        <dl>
                            <dt>Assignee</dt>
                            <dd>
                                {{ $task->user?->name ?? 'Unassigned' }}
                            </dd>
                        </dl>
                    </td>
                </tr>
            </table>
            <dl>
                <dt>Task ID</dt>
                <dd class="resource-id">
                    {{ $task->getKey() }}
                </dd>
            </dl>
        </div>
    </section>

    {{-- Detailed Summary Information --}}
    @if ($detail === 'detailed')

        {{-- Task Details --}}
        <section class="card card-cyan">
            <div class="card-header">
                <h2>Task Details</h2>
            </div>
            <div class="card-body">
                <dl>
                    <dt>Description</dt>
                    <dd class="preserve-text">{{ $task->description ?? 'No description provided.' }}</dd>
                    <dt>Due Date</dt>
                    <dd>
                        {{ $task->due_date?->format('d M Y') ?? 'No due date' }}
                    </dd>
                </dl>
                <table class="columns">
                    <tr>
                        <td class="column-left">
                            <dl>
                                <dt>Created At</dt>
                                <dd>
                                    {{ $task->created_at?->format('d M Y, H:i') ?? 'Unavailable' }}
                                </dd>
                            </dl>
                        </td>
                        <td class="column-right">
                            <dl>
                                <dt>Updated At</dt>
                                <dd>
                                    {{ $task->updated_at?->format('d M Y, H:i') ?? 'Unavailable' }}
                                </dd>
                            </dl>
                        </td>
                    </tr>
                </table>
            </div>
        </section>

        {{-- Assigned User and Project --}}
        <table class="columns">
            <tr>

                {{-- Assigned User --}}
                <td class="column-left">
                    <section class="card card-purple card-compact">
                        <div class="card-header">
                            <h2>Assigned User</h2>
                        </div>
                        <div class="card-body">
                            @if ($task->user)
                                <h3 class="resource-name">
                                    {{ $task->user->name }}
                                </h3>
                                <dl>
                                    <dt>Email Address</dt>
                                    <dd>{{ $task->user->email }}</dd>
                                    <dt>User ID</dt>
                                    <dd class="resource-id">
                                        {{ $task->user->getKey() }}
                                    </dd>
                                </dl>
                            @else
                                <div class="empty-state">
                                    No user assigned.
                                </div>
                            @endif
                        </div>
                    </section>
                </td>

                {{-- Project --}}
                <td class="column-right">
                    <section class="card card-orange card-compact">
                        <div class="card-header">
                            <h2>Project</h2>
                        </div>
                        <div class="card-body">
                            @if ($task->project)
                                <h3 class="resource-name">
                                    {{ $task->project->name }}
                                </h3>
                                <dl>
                                    <dt>Project ID</dt>
                                    <dd class="resource-id">
                                        {{ $task->project->getKey() }}
                                    </dd>
                                </dl>
                            @else
                                <div class="empty-state">
                                    No project assigned.
                                </div>
                            @endif
                        </div>
                    </section>
                </td>
            </tr>
        </table>

        {{-- Checklist Items --}}
        @php
            $totalItems = $task->checklistItems->count();

            $completedItems = $task->checklistItems
                ->filter(fn ($item) => $item->completed)
                ->count();

            $completionPercentage = $totalItems > 0
                ? round(($completedItems / $totalItems) * 100)
                : 0;
        @endphp

        <section class="card card-green">
            <div class="card-header">
                <h2>Checklist Items ({{ $totalItems }})</h2>
            </div>
            <div class="card-body">
                @if ($totalItems > 0)

                    {{-- Completion Progress --}}
                    <div class="progress-container">
                        <p class="progress-label">
                            {{ $completedItems }} of {{ $totalItems }}
                            items completed
                            ({{ $completionPercentage }}%)
                        </p>
                        <div class="progress-track">
                            <div
                                class="progress-fill"
                                style="width: {{ $completionPercentage }}%;">
                            </div>
                        </div>
                    </div>
                @endif

                @forelse ($task->checklistItems as $item)
                    <div class="resource-item">
                        <table class="resource-item-header">
                            <tr>
                                <td>
                                    <h3 class="resource-name">
                                        {{ $item->label }}
                                    </h3>
                                </td>
                                <td class="align-right">
                                    <span class="badge {{ $item->completed
                                        ? 'badge-success'
                                        : 'badge-warning' }}">

                                        {{ $item->completed
                                            ? 'Completed'
                                            : 'Incomplete' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                        <p class="resource-id">
                            ID: {{ $item->getKey() }}
                        </p>
                    </div>
                @empty
                    <div class="empty-state">
                        No checklist items available.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Tags --}}
        <section class="card card-pink">
            <div class="card-header">
                <h2>Tags ({{ $task->tags->count() }})</h2>
            </div>
            <div class="card-body">
                @forelse ($task->tags as $tag)
                    @php
                        $tagColour = preg_match(
                            '/\A#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})\z/',
                            (string) $tag->color
                        ) ? $tag->color : '#94a3b8';
                    @endphp

                    <div class="resource-item">
                        <h3 class="resource-name">
                            <span
                                class="tag-colour"
                                style="background-color: {{ $tagColour }};">
                            </span>
                            {{ $tag->name }}
                        </h3>
                        <table class="columns">
                            <tr>
                                <td class="column-left">
                                    <dl>
                                        <dt>Tag ID</dt>
                                        <dd class="resource-id">
                                            {{ $tag->getKey() }}
                                        </dd>
                                    </dl>
                                </td>
                                <td class="column-right">
                                    <dl>
                                        <dt>Colour</dt>
                                        <dd>
                                            {{ $tag->color ?? 'Not specified' }}
                                        </dd>
                                    </dl>
                                </td>
                            </tr>
                        </table>
                    </div>
                @empty
                    <div class="empty-state">
                        No tags assigned to this task.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Comments --}}
        <section class="card card-slate">
            <div class="card-header">
                <h2>Comments ({{ $task->comments->count() }})</h2>
            </div>
            <div class="card-body">
                @forelse ($task->comments->sortBy('created_at') as $comment)
                    <div class="resource-item">
                        <table class="resource-item-header">
                            <tr>
                                <td>
                                    <h3 class="resource-name">
                                        {{ $comment->user?->name ?? 'Unknown user' }}
                                    </h3>
                                    <p class="comment-meta">
                                        {{ $comment->user?->email ?? 'Email unavailable' }}
                                    </p>
                                </td>
                                <td class="align-right">
                                    <p class="comment-meta">
                                        {{ $comment->created_at?->format('d M Y, H:i') }}
                                    </p>
                                </td>
                            </tr>
                        </table>
                        <div class="comment-content">{{ $comment->content }}</div>
                        <dl>
                            <dt>Comment ID</dt>
                            <dd class="resource-id">
                                {{ $comment->getKey() }}
                            </dd>
                            <dt>Author ID</dt>
                            <dd class="resource-id">
                                {{ $comment->user?->getKey() ?? 'Unavailable' }}
                            </dd>
                        </dl>
                        <table class="columns">
                            <tr>
                                <td class="column-left">
                                    <dl>
                                        <dt>Created At</dt>
                                        <dd>
                                            {{ $comment->created_at?->format('d M Y, H:i') ?? 'Unavailable' }}
                                        </dd>
                                    </dl>
                                </td>
                                <td class="column-right">
                                    <dl>
                                        <dt>Updated At</dt>
                                        <dd>
                                            {{ $comment->updated_at?->format('d M Y, H:i') ?? 'Unavailable' }}
                                        </dd>
                                    </dl>
                                </td>
                            </tr>
                        </table>
                    </div>
                @empty
                    <div class="empty-state">
                        No comments have been added to this task.
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    {{-- Report Footer --}}
    <footer class="report-footer">
        <p>Project Management API &bull; Task Summary Report</p>
        <p>
            Generated on
            {{ $summary->snapshot_at->format('d F Y, H:i') }}
        </p>
    </footer>
</body>
</html>
