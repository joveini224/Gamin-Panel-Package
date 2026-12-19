<?php

namespace Gamino\Panel\Modules\Menus\Http\Controllers;

use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Gamino\Panel\Modules\Menus\DataTables\MenusTable;
use Gamino\Panel\Modules\Menus\Enums\MenuItemType;
use Gamino\Panel\Modules\Menus\Http\Requests\StoreMenuRequest;
use Gamino\Panel\Modules\Menus\Http\Requests\UpdateMenuRequest;
use Gamino\Panel\Modules\Menus\Models\Menu;
use Gamino\Panel\Modules\Menus\Services\MenuService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MenusController extends Controller
{
    public function __construct(public MenuService $menuService) {}

    public function index(Request $request, MenusTable $table): View|StreamedResponse|Response
    {
        if ($export = $table->handleExportIfRequested($request)) {
            return $export;
        }

        return view('menus::menus.index', [
            'table' => $table,
        ]);
    }

    public function create(BreadcrumbManager $breadcrumbs): View
    {
        $breadcrumbs->push(__('menus::menus.create_title'));

        return view('menus::menus.create', [
            'locations' => $this->locationOptions(),
        ]);
    }

    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $menu = Menu::query()->create($request->validated());
        $this->menuService->clearCache($menu);

        return redirect()
            ->route('menus.builder', $menu)
            ->with('success', __('menus::menus.messages.created'));
    }

    public function edit(Menu $menu, BreadcrumbManager $breadcrumbs): View
    {
        $breadcrumbs->push($menu->name, route('menus.builder', $menu));
        $breadcrumbs->push(__('menus::menus.edit_title'));

        return view('menus::menus.edit', [
            'menu' => $menu,
            'locations' => $this->locationOptions(),
        ]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $previousSlug = $menu->slug;
        $previousLocation = $menu->location;

        $menu->update($request->validated());
        $this->menuService->clearCache($menu, $previousSlug, $previousLocation);

        return redirect()
            ->route('menus.edit', $menu)
            ->with('success', __('menus::menus.messages.updated'));
    }

    public function builder(Menu $menu, BreadcrumbManager $breadcrumbs): View
    {
        $menu->load('items');
        $breadcrumbs->push($menu->name);

        $treeItems = $menu->buildTree(false)
            ->map(fn ($item): array => $item->toTreeArray())
            ->values()
            ->all();

        return view('menus::menus.builder', [
            'menu' => $menu,
            'treeItems' => $treeItems,
            'maxDepth' => (int) config('menus.max_depth', 4),
            'itemTypes' => MenuItemType::options(),
        ]);
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $this->menuService->clearCache($menu);
        $menu->delete();

        return redirect()
            ->route('menus.index')
            ->with('success', __('menus::menus.messages.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = collect((array) $request->input('ids', []))
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $deleted = 0;
        if ($ids !== []) {
            $menus = Menu::query()->whereIn('id', $ids)->get();
            foreach ($menus as $menu) {
                $this->menuService->clearCache($menu);
            }
            $deleted = Menu::query()->whereIn('id', $ids)->delete();
        }

        return redirect()
            ->route('menus.index')
            ->with('success', __('menus::menus.messages.bulk_deleted', ['count' => $deleted]));
    }

    /**
     * @return array<string, string>
     */
    private function locationOptions(): array
    {
        $options = [];
        foreach ((array) config('menus.locations', []) as $key => $translationKey) {
            $options[(string) $key] = __((string) $translationKey);
        }

        return $options;
    }
}
