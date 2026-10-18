<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Tags;

use App\Http\Payloads\Tags\NewTag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreTagRequest extends FormRequest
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
            "name" => ["required", "unique:tags", "string"],
            "color" => ["required", "string"],
        ];
    }

    public function payload(): NewTag
    {
        $data = $this->validated();

        return new NewTag(
            name: (string) $data["name"],
            color: (string) $data["color"],
        );
    }
}
