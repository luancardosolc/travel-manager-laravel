<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only admins can update user roles
        return $this->user()->canManageUsers();
    }

    public function rules(): array
    {
        return [
            'role' => [
                'required',
                'string',
                Rule::in(User::getRoles()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Role is required',
            'role.string' => 'Role must be a string',
            'role.in' => 'Invalid role. Valid roles are: ' . implode(', ', User::getRoles()),
        ];
    }
}
