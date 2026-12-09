<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('address')) ?? false;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:30'],
            'is_default' => ['required', 'boolean'],
        ];
    }
}
