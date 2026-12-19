<?php

namespace Gamino\Panel\Modules\Menus\Http\Controllers;

use Gamino\Panel\Modules\Menus\Http\Requests\ReorderMenuItemsRequest;
use Gamino\Panel\Modules\Menus\Http\Requests\StoreMenuItemRequest;
use Gamino\Panel\Modules\Menus\Http\Requests\UpdateMenuItemRequest;
use Gamino\Panel\Modules\Menus\Models\Menu;
use Gamino\Panel\Modules\Menus\Models\MenuItem;
use Gamino\Panel\Modules\Menus\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use InvalidArgumentException;

class MenuItemsController extends Controller
{
    public function __construct(public MenuService $menuService) {}

    public function store(StoreMenuItemRequest $request, Menu $menu): JsonResponse
    {
        $validated = $request->validated();

        $nextOrder = (int) $menu->items()
            ->where('parent_id', $validated['parent_id'] ?? null)
            ->max('sort_order');

        $item = $menu->items()->create([
            'parent_id' => $validated['parent_id'] ?? null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'url' => $validated['url'],
            'target' => $validated['target'],
            'icon' => $validated['icon'] ?? null,
            'css_class' => $validated['css_class'] ?? null,
            'sort_order' => $nextOrder + 1,
            'is_active' => $validated['is_active'],
        ]);

        $this->menuService->clearCache($menu);

        return response()->json([
            'message' => __('menus::menus.messages.item_created'),
            'item' => $item->toTreeArray(),
        ], 201);
    }

    public function update(UpdateMenuItemRequest $request, Menu $menu, MenuItem $item): JsonResponse
    {
        abort_unless((int) $item->menu_id === (int) $menu->getKey(), 404);

        $item->update($request->validated());
        $this->menuService->clearCache($menu);

        return response()->json([
            'message' => __('menus::menus.messages.item_updated'),
            'item' => $item->fresh()->toTreeArray(),
        ]);
    }

    public function destroy(Menu $menu, MenuItem $item): JsonResponse
    {
        abort_unless((int) $item->menu_id === (int) $menu->getKey(), 404);

        $item->delete();
        $this->menuService->clearCache($menu);

        return response()->json([
            'message' => __('menus::menus.messages.item_deleted'),
        ]);
    }

    public function reorder(ReorderMenuItemsRequest $request, Menu $menu): JsonResponse
    {
        try {
            $this->menuService->syncTree($menu, $request->validated('items'));
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => __('menus::menus.messages.reordered'),
        ]);
    }
}
