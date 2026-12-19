<?php

namespace Gamino\Panel\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => __('auth::profile.validation.current_password_required'),
            'current_password.current_password' => __('auth::profile.validation.current_password_invalid'),
            'password.required' => __('auth::profile.validation.password_required'),
            'password.min' => __('auth::profile.validation.password_min'),
            'password.confirmed' => __('auth::profile.validation.password_confirmed'),
        ];
    }
}
