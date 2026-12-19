<?php

namespace Gamino\Panel\Modules\Menus\Http\Requests;

use Gamino\Panel\Modules\Menus\Enums\MenuItemType;
use Gamino\Panel\Modules\Menus\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $parentId = $this->input('parent_id');

        $this->merge([
            'type' => $this->input('type', MenuItemType::Link->value),
            'target' => $this->input('target', '_self'),
            'is_active' => $this->boolean('is_active', true),
            'parent_id' => filled($parentId) ? (is_numeric($parentId) ? (int) $parentId : $parentId) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Menu|null $menu */
        $menu = $this->route('menu');

        return [
            'type' => ['required', 'string', Rule::enum(MenuItemType::class)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('menu_items', 'id')->where(fn ($q) => $q->where('menu_id', $menu?->getKey())),
            ],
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
            'parent_id' => __('menus::menus.item_fields.parent'),
            'is_active' => __('menus::menus.item_fields.is_active'),
        ];
    }
}
