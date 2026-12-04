<?php

namespace App\Http\Requests;

use App\Models\Paper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPapersRequest extends FormRequest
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
            'reading_status' => ['sometimes', Rule::in(Paper::READING_STATUSES)],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
