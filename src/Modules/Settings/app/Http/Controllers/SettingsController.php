<?php

namespace Gamino\Panel\Modules\Settings\Http\Controllers;

use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Gamino\Panel\Modules\Core\Navigation\TabItem;
use Gamino\Panel\Modules\Core\Navigation\TabNav;
use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Gamino\Panel\Modules\Settings\Support\SettingsRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingsRegistry $registry,
        protected SettingsService $settings,
    ) {}

    public function index(BreadcrumbManager $breadcrumbs, ?string $tab = null): View
    {
        $this->authorizeManage();

        $tabs = $this->registry->tabs();
        $activeKey = ($tab !== null && isset($tabs[$tab]))
            ? $tab
            : ($this->registry->firstTabKey() ?? 'general');

        $activeTab = $tabs[$activeKey] ?? abort(404);

        $tabItems = [];
        foreach ($tabs as $item) {
            $tabItem = TabItem::make($item->key, $item->label)
                ->route('settings.general', ['tab' => $item->key])
                ->active($item->key === $activeKey);

            if ($item->icon) {
                $tabItem->icon($item->icon);
            }
            if ($item->description) {
                $tabItem->description($item->description);
            }

            $tabItems[] = $tabItem;
        }

        $tabNav = TabNav::make($tabItems)
            ->title('core::common.nav_general_settings')
            ->icon('bi-sliders');

        $values = [];
        $mediaPreviews = [];

        foreach ($activeTab->fields as $field) {
            $val = $this->settings->getRaw($activeTab->key, $field->key, $field->default);
            $values[$field->key] = $val;

            if ($field->type === 'media' && filled($val) && class_exists(Media::class)) {
                $media = Media::query()->find($val);
                if ($media !== null) {
                    $mediaPreviews[$field->key] = [
                        'url' => method_exists($media, 'url') ? $media->url('thumb') : null,
                        'name' => $media->original_name ?? $media->file_name ?? ('#'.$media->id),
                    ];
                }
            }
        }

        return view('settings::index', [
            'tabNav' => $tabNav,
            'activeTab' => $activeTab,
            'values' => $values,
            'mediaPreviews' => $mediaPreviews,
            'locales' => (array) config('locales.supported', []),
        ]);
    }

    public function update(Request $request, string $tab): RedirectResponse
    {
        $this->authorizeManage();

        $tabObj = $this->registry->getTab($tab);
        if ($tabObj === null) {
            abort(404);
        }

        $rules = [];
        foreach ($tabObj->fields as $field) {
            if ($field->rules !== []) {
                $rules[$field->key] = $field->rules;
            }
        }

        if ($rules !== []) {
            $request->validate($rules);
        }

        $this->settings->saveTab($tabObj->key, $request->all());

        return redirect()
            ->route('settings.general', ['tab' => $tabObj->key])
            ->with('success', __('settings::settings.saved'));
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user === null) {
            abort(403);
        }

        if (method_exists($user, 'can') && ! $user->can('settings.manage')) {
            abort(403);
        }
    }
}
