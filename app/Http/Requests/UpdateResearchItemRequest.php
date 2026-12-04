<?php

namespace App\Http\Requests;

use App\Models\ResearchItem;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateResearchItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        if ($item instanceof ResearchItem && $this->user()?->cannot('view', $item)) {
            abort(404);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        // Ownership of an item can never be transferred by a researcher.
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
                'sometimes',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($user) {
                    $query->where('role', User::ROLE_RESEARCHER)
                        ->where('supervisor_id', $user->getKey());
                }),
            ]
            : ['sometimes'];

        return [
            'researcher_id' => $researcherRule,
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type' => ['sometimes', Rule::in(ResearchItem::TYPES)],
            'status' => ['sometimes', Rule::in(ResearchItem::STATUSES)],
            'priority' => ['sometimes', Rule::in(ResearchItem::PRIORITIES)],
            'due_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'blocked_reason' => ['sometimes', 'nullable', 'string', 'max:2000', 'required_if:status,blocked'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var ResearchItem|null $item */
            $item = $this->route('item');
            $status = $this->input('status', $item?->status);
            $reason = $this->input('blocked_reason', $item?->blocked_reason);

            if ($status === 'blocked' && blank($reason)) {
                $validator->errors()->add(
                    'blocked_reason',
                    'A blocked item must carry a blocked_reason.'
                );
            }
        });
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
