<?php

namespace CampusFind\LostAndFound\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class VerifyFoundResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('user')->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('found_item_reference') && is_string($this->input('found_item_reference'))) {
            $trimmed = trim($this->input('found_item_reference'));
            $this->merge([
                'found_item_reference' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'create_found_item' => ['nullable', 'boolean'],
            'found_item_reference' => [
                'exclude_if:create_found_item,1,true',
                'required',
                'string',
                'min:3',
                'max:64',
                'regex:/^[A-Za-z0-9\-_]+$/',
            ],
            'verification_evidence' => ['required', 'string', 'max:2000'],
        ];
    }
}
