<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Cliente;
    }

    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'min:1', 'max:20']];
    }
}
