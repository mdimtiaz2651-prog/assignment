<?php

namespace App\Http\Requests;

use App\Models\Paper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaperRequest extends FormRequest
{
    public function authorize(): bool
    {
        $paper = $this->route('paper');

        if ($paper instanceof Paper && $this->user()?->cannot('view', $paper)) {
            abort(404);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'authors' => ['sometimes', 'required', 'string', 'max:255'],
            'year' => ['sometimes', 'required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'venue' => ['sometimes', 'required', 'string', 'max:255'],
            'doi' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                Rule::unique('papers', 'doi')->ignore($this->route('paper')),
            ],
            'url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'reading_status' => ['sometimes', Rule::in(Paper::READING_STATUSES)],
        ];
    }
}
