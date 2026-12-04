<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncResearchItemPapersRequest extends FormRequest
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
            'papers' => ['present', 'array'],
            'papers.*' => [
                'integer',
                'distinct',
                Rule::exists('papers', 'id')->where(
                    fn ($query) => $query->where('added_by', $this->user()->getKey())
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'papers.*.exists' => 'You may only attach papers that you added.',
        ];
    }
}
