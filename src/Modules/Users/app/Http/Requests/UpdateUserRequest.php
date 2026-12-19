<?php

namespace Gamino\Panel\Modules\Users\Http\Requests;

use Gamino\Panel\Support\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userParam = $this->route('user');
        $userId = $userParam instanceof Model ? $userParam->getKey() : $userParam;

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(Panel::userModel(), 'email')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'email_verified' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('users::users.fields.name'),
            'email' => __('users::users.fields.email'),
            'password' => __('users::users.fields.password'),
            'roles' => __('users::users.fields.roles'),
            'avatar_media_id' => __('users::users.fields.avatar'),
        ];
    }
}
