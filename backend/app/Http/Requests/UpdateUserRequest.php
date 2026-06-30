<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email:rfc', 'max:255', 'unique:users,email,'.$this->route('user')?->id],
            'role_id' => ['sometimes', 'nullable', 'integer', 'exists:roles,id'],
            'is_admin' => ['sometimes', 'boolean'],
        ];
    }
}
