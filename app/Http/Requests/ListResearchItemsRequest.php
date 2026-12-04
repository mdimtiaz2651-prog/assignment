<?php

namespace App\Http\Requests;

use App\Models\ResearchItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListResearchItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(ResearchItem::STATUSES)],
            'type' => ['sometimes', Rule::in(ResearchItem::TYPES)],
            'priority' => ['sometimes', Rule::in(ResearchItem::PRIORITIES)],
            'researcher_id' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'string', 'max:255'],
            'overdue' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
