<?php

namespace Gamino\Panel\Modules\Auth\Http\Requests;

use Gamino\Panel\Support\Panel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(Panel::userModel())->ignore($this->user()?->getKey()),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('auth::profile.validation.name_required'),
            'name.max' => __('auth::profile.validation.name_max'),
            'email.required' => __('auth::profile.validation.email_required'),
            'email.email' => __('auth::profile.validation.email_format'),
            'email.unique' => __('auth::profile.validation.email_unique'),
            'avatar.image' => __('auth::profile.validation.avatar_image'),
            'avatar.mimes' => __('auth::profile.validation.avatar_mimes'),
            'avatar.max' => __('auth::profile.validation.avatar_max'),
        ];
    }
}
