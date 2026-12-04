<?php

namespace App\Http\Requests;

use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResearchItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // A researcher may only create work for themselves. Any researcher_id
        // supplied in the body is discarded before validation or persistence.
        if ($this->user()?->isResearcher()) {
            $this->isJson()
                ? $this->json()->remove('researcher_id')
                : $this->request->remove('researcher_id');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();

        $researcherRule = $user->isSupervisor()
            ? [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($user) {
                    $query->where('role', User::ROLE_RESEARCHER)
                        ->where('supervisor_id', $user->getKey());
                }),
            ]
            : ['sometimes'];

        return [
            'researcher_id' => $researcherRule,
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::in(ResearchItem::TYPES)],
            'status' => ['sometimes', Rule::in(ResearchItem::STATUSES)],
            'priority' => ['sometimes', Rule::in(ResearchItem::PRIORITIES)],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'blocked_reason' => ['nullable', 'string', 'max:2000', 'required_if:status,blocked'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'researcher_id.exists' => 'The selected researcher must be one of your own researchers.',
        ];
    }
}
