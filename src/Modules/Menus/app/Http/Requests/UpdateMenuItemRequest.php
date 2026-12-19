<?php

namespace Gamino\Panel\Modules\Menus\Http\Requests;

use Gamino\Panel\Modules\Menus\Enums\MenuItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', MenuItemType::Link->value),
            'target' => $this->input('target', '_self'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::enum(MenuItemType::class)],
            'title' => ['required', 'string', 'min:1', 'max:150'],
            'url' => ['required', 'string', 'max:2048'],
            'target' => ['required', 'string', Rule::in(['_self', '_blank'])],
            'icon' => ['nullable', 'string', 'max:80'],
            'css_class' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('menus::menus.item_fields.title'),
            'url' => __('menus::menus.item_fields.url'),
            'target' => __('menus::menus.item_fields.target'),
            'icon' => __('menus::menus.item_fields.icon'),
            'css_class' => __('menus::menus.item_fields.css_class'),
            'is_active' => __('menus::menus.item_fields.is_active'),
        ];
    }
}
