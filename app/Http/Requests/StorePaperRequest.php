<?php

namespace App\Http\Requests;

use App\Models\Paper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaperRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'authors' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'venue' => ['required', 'string', 'max:255'],
            'doi' => ['nullable', 'string', 'max:255', 'unique:papers,doi'],
            'url' => ['nullable', 'url', 'max:2048'],
            'reading_status' => ['required', Rule::in(Paper::READING_STATUSES)],
        ];
    }
}
