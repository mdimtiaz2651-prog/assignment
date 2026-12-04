<?php

namespace App\Http\Requests;

use App\Models\ResearchItem;
use Illuminate\Foundation\Http\FormRequest;

class StoreProgressLogRequest extends FormRequest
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
            'log_date' => ['required', 'date', 'before_or_equal:today'],
            'hours' => ['required', 'numeric', 'min:0.01', 'max:24'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
