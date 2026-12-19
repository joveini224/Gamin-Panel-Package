<?php

namespace Gamino\Panel\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:4'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => __('auth::login.validation.email_required'),
            'email.email' => __('auth::login.validation.email_format'),
            'password.required' => __('auth::login.validation.password_required'),
            'password.min' => __('auth::login.validation.password_min'),
        ];
    }
}
