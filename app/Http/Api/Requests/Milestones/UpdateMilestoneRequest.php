<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Milestones;

use App\Http\Payloads\Milestones\NewMilestone;
use App\Models\Milestone;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMilestoneRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['sometimes', 'required', Rule::exists('projects', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail())],
            'title' => ['sometimes', 'required', 'string'],
            'description' => ['sometimes', 'required', 'string'],
            'due_date' => [
                'sometimes',
                'required',
                'string',
                'date_format:Y-m-d',
            ],
            'completed_at' => ['nullable', 'string', 'date_format:Y-m-d'],
        ];
    }

    public function payload(Milestone $milestone): NewMilestone
    {
        $data = $this->validated();

        return new NewMilestone(
            projectId: $data['project_id'] ?? $milestone->project_id,
            title: (string) $data['title'] ?? $milestone->title,
            description: (string) $data['description'] ??
                $milestone->description,
            dueDate: $data['due_date'] ?? $milestone->due_date,
            completedAt: $data['completed_at'] ?? $milestone->completed_at,
        );
    }
}
