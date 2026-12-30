<?php

namespace App\Http\Requests;

use App\Models\ModerationAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('moderate') === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(array_keys(ModerationAction::DECISIONS))],
            'note' => ['nullable', 'required_unless:action,'.ModerationAction::DISMISS, 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required_unless' => 'Please write a reason. It is sent to the seller.'];
    }
}
