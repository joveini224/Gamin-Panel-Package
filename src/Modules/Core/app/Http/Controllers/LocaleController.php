<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $normalized = strtolower($locale);
        $supported = (array) config('locales.supported', []);

        if (! array_key_exists($normalized, $supported)) {
            abort(404);
        }

        $request->session()->put('locale', $normalized);
        App::setLocale($normalized);

        return redirect()->back()->with('info', __('core::common.locale_switched'));
    }
}
