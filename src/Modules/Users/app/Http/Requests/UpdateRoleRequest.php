<?php

namespace Gamino\Panel\Modules\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UpdateRoleRequest extends FormRequest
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
        $roleParam = $this->route('role');
        $roleId = $roleParam instanceof Role ? $roleParam->getKey() : $roleParam;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique(Role::class, 'name')->ignore($roleId)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('users::roles.fields.name'),
            'permissions' => __('users::roles.fields.permissions'),
        ];
    }
}
