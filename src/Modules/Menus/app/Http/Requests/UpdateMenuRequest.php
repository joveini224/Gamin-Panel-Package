<?php

namespace Gamino\Panel\Modules\Menus\Http\Requests;

use Gamino\Panel\Modules\Menus\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $slug = (string) $this->input('slug', '');
        if ($slug !== '') {
            $this->merge([
                'slug' => Str::slug($slug),
            ]);
        }

        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Menu|null $menu */
        $menu = $this->route('menu');
        $locations = array_keys((array) config('menus.locations', []));

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'slug' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('menus', 'slug')->ignore($menu?->getKey()),
            ],
            'location' => ['nullable', 'string', 'max:50', Rule::in($locations)],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('menus::menus.fields.name'),
            'slug' => __('menus::menus.fields.slug'),
            'location' => __('menus::menus.fields.location'),
            'description' => __('menus::menus.fields.description'),
            'is_active' => __('menus::menus.fields.is_active'),
        ];
    }
}
