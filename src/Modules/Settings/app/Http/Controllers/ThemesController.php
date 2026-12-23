<?php

namespace Gamino\Panel\Modules\Settings\Http\Controllers;

use Gamino\Panel\Modules\Core\Themes\ThemeManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

class ThemesController extends Controller
{
    public function __construct(protected ThemeManager $themes) {}

    public function index(): View
    {
        $this->authorizeManage();

        return view('settings::themes', [
            'themes' => $this->themes->discover(true),
            'activeTheme' => $this->themes->active(),
        ]);
    }

    public function activate(string $theme): RedirectResponse
    {
        $this->authorizeManage();

        if (! $this->themes->activate($theme)) {
            abort(404);
        }

        return redirect()
            ->route('settings.themes')
            ->with('success', __('settings::settings.saved'));
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if ($user === null || (method_exists($user, 'can') && ! $user->can('settings.manage'))) {
            abort(403);
        }
    }
}
