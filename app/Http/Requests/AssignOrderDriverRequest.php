<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignOrderDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignDriver', $this->route('order')) ?? false;
    }

    public function rules(): array
    {
        return [
            'driver_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Repartidor->value),
            ],
        ];
    }

    public function messages(): array
    {
        return ['driver_id.exists' => 'Selecciona una cuenta con rol de repartidor.'];
    }
}
