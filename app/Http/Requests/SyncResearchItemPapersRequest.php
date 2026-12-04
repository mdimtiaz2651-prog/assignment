<?php

namespace App\Http\Requests;

use App\Models\ResearchItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncResearchItemPapersRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        if ($item instanceof ResearchItem && $this->user()?->cannot('view', $item)) {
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
