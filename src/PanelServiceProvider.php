<?php

namespace Gamino\Panel;

use Gamino\Panel\Console\Commands\InstallPanelCommand;
use Gamino\Panel\Console\Commands\MakeAdminCommand;
use Gamino\Panel\Console\Commands\MakeCrudCommand;
use Gamino\Panel\Console\Commands\MakeModuleCommand;
use Gamino\Panel\Modules\Core\Http\Middleware\CheckMaintenanceMode;
use Gamino\Panel\Modules\Core\Http\Middleware\DecodeEncodedInputs;
use Gamino\Panel\Modules\Core\Http\Middleware\ProtectWithHoneypot;
use Gamino\Panel\Modules\Core\Http\Middleware\SetLocale;
use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Gamino\Panel\Modules\Core\Navigation\MenuItem;
use Gamino\Panel\Modules\Core\Navigation\MenuRegistry;
use Gamino\Panel\Modules\Core\Services\NotificationService;
use Gamino\Panel\Modules\Core\Services\ValueCodec;
use Gamino\Panel\Modules\Core\Support\SitemapRegistry;
use Gamino\Panel\Modules\Core\Themes\ThemeManager;
use Gamino\Panel\Modules\Core\Validation\CoreValidator;
use Gamino\Panel\Modules\Core\Validation\RequestValidationSchema;
use Gamino\Panel\Modules\Dashboard\Support\DashboardRegistry;
use Gamino\Panel\Modules\Dashboard\Support\DashboardStat;
use Gamino\Panel\Modules\Media\Services\ImageResizer;
use Gamino\Panel\Modules\Media\Services\MediaService;
use Gamino\Panel\Modules\Menus\Services\MenuService;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Gamino\Panel\Modules\Settings\Support\DefaultSettingsRegistrar;
use Gamino\Panel\Modules\Settings\Support\SettingsRegistry;
use Gamino\Panel\Support\Panel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

class PanelServiceProvider extends ServiceProvider
{
    /**
     * Built-in module directory names mapped to their lowercase namespace.
     *
     * @var array<string, string>
     */
    private const array BUILT_IN_MODULES = [
        'Core' => 'core',
        'Auth' => 'auth',
        'Dashboard' => 'dashboard',
        'Media' => 'media',
        'Users' => 'users',
        'Menus' => 'menus',
        'Settings' => 'settings',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(Panel::packagePath('config/panel.php'), 'panel');
        $this->mergeConfigFrom(Panel::packagePath('config/media.php'), 'media');
        $this->mergeConfigFrom(Panel::packagePath('config/locales.php'), 'locales');
        $this->mergeConfigFrom(Panel::packagePath('config/themes.php'), 'themes');

        $this->app->singleton(Panel::class);
        $this->app->singleton(ValueCodec::class);
        $this->app->singleton(RequestValidationSchema::class);
        $this->app->singleton(MenuRegistry::class);
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(DashboardRegistry::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(SitemapRegistry::class);
        $this->app->scoped(BreadcrumbManager::class);

        if (Panel::moduleEnabled('media')) {
            $this->app->singleton(ImageResizer::class);
            $this->app->singleton(MediaService::class);
        }

        if (Panel::moduleEnabled('menus')) {
            $this->app->singleton(MenuService::class);
        }

        if (Panel::moduleEnabled('settings')) {
            $this->app->singleton(SettingsRegistry::class);
            $this->app->singleton(SettingsService::class);
        }
    }

    public function boot(): void
    {
        $this->registerMiddleware();
        $this->registerValidationAndMacros();
        $this->registerRouteBindings();
        $this->registerBuiltInModules();
        $this->registerBladeComponents();
        $this->registerSuperAdminGate();
        $this->registerDefaultSettings();
        $this->registerThemeViews();
        $this->registerDashboardDefaults();
        $this->registerNavigation();
        $this->registerPublishing();
        $this->registerCommands();
    }

    protected function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);

        $router->prependMiddlewareToGroup('web', DecodeEncodedInputs::class);
        $router->prependMiddlewareToGroup('api', DecodeEncodedInputs::class);
        $router->pushMiddlewareToGroup('web', SetLocale::class);
        $router->pushMiddlewareToGroup('api', SetLocale::class);
        $router->pushMiddlewareToGroup('web', HandlePrecognitiveRequests::class);
        $router->pushMiddlewareToGroup('web', CheckMaintenanceMode::class);
        $router->aliasMiddleware('honeypot', ProtectWithHoneypot::class);

        $kernel = $this->app->make(Kernel::class);
        if (method_exists($kernel, 'prependMiddlewareToGroup')) {
            $kernel->prependMiddlewareToGroup('web', DecodeEncodedInputs::class);
            $kernel->prependMiddlewareToGroup('api', DecodeEncodedInputs::class);
        }
        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
            $kernel->appendMiddlewareToGroup('web', SetLocale::class);
            $kernel->appendMiddlewareToGroup('api', SetLocale::class);
            $kernel->appendMiddlewareToGroup('web', HandlePrecognitiveRequests::class);
            $kernel->appendMiddlewareToGroup('web', CheckMaintenanceMode::class);
        }
    }

    protected function registerValidationAndMacros(): void
    {
        Validator::resolver(static function ($translator, $data, $rules, $messages, $attributes): CoreValidator {
            return new CoreValidator($translator, $data, $rules, $messages, $attributes);
        });

        if (! Request::hasMacro('encodedId')) {
            Request::macro('encodedId', function (string $key, ?string $context = null, bool $abortOnInvalid = true): ?int {
                /** @var Request $this */
                if (! $this->filled($key)) {
                    return null;
                }

                $decoded = app(ValueCodec::class)->decodedIntFromRequest($this, $key, $context);

                if ($decoded === null && $abortOnInvalid) {
                    abort(404);
                }

                return $decoded;
            });
        }

        if (! Request::hasMacro('encodedIds')) {
            Request::macro('encodedIds', function (string $key, ?string $context = null): array {
                /** @var Request $this */
                return app(ValueCodec::class)->decodedIntsFromRequest($this, $key, $context);
            });
        }
    }

    protected function registerRouteBindings(): void
    {
        if (! Panel::moduleEnabled('users')) {
            return;
        }

        Route::bind('user', static function (mixed $value): mixed {
            $userModel = Panel::userModel();
            $instance = new $userModel;

            $resolved = $instance->resolveRouteBinding($value);

            if ($resolved === null) {
                abort(404);
            }

            return $resolved;
        });
    }

    protected function registerBuiltInModules(): void
    {
        foreach (self::BUILT_IN_MODULES as $studly => $lower) {
            if (! Panel::moduleEnabled($lower)) {
                continue;
            }

            $modulePath = Panel::packagePath("src/Modules/{$studly}");

            $viewsPath = "{$modulePath}/resources/views";
            if (is_dir($viewsPath)) {
                $this->loadViewsFrom($viewsPath, $lower);
            }

            $langPath = "{$modulePath}/lang";
            if (is_dir($langPath)) {
                $this->loadTranslationsFrom($langPath, $lower);
            }

            $migrationsPath = "{$modulePath}/database/migrations";
            if (is_dir($migrationsPath)) {
                $this->loadMigrationsFrom($migrationsPath);
            }

            $webRoutes = "{$modulePath}/routes/web.php";
            if (is_file($webRoutes)) {
                $this->loadRoutesFrom($webRoutes);
            }
        }
    }

    protected function registerBladeComponents(): void
    {
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade): void {
            $coreComponents = Panel::packagePath('src/Modules/Core/resources/views/components');
            if (is_dir($coreComponents)) {
                $blade->anonymousComponentNamespace($coreComponents, 'core');
            }

            if (Panel::moduleEnabled('media')) {
                $mediaComponents = Panel::packagePath('src/Modules/Media/resources/views/components');
                if (is_dir($mediaComponents)) {
                    $blade->anonymousComponentNamespace($mediaComponents, 'media');
                }
            }

            if (Panel::moduleEnabled('menus')) {
                $menusComponents = Panel::packagePath('src/Modules/Menus/resources/views/components');
                if (is_dir($menusComponents)) {
                    $blade->anonymousComponentNamespace($menusComponents, 'menus');
                }
            }

            $blade->directive('validateRequest', static function (string $expression): string {
                return "<?php echo app(\\Gamino\\Panel\\Modules\\Core\\Validation\\RequestValidationSchema::class)->renderAttributes({$expression}); ?>";
            });
        });
    }

    protected function registerSuperAdminGate(): void
    {
        if (! Panel::moduleEnabled('users')) {
            return;
        }

        Gate::before(static function ($user, string $ability): ?bool {
            if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
                return true;
            }

            return null;
        });
    }

    protected function registerNavigation(): void
    {
        /** @var MenuRegistry $registry */
        $registry = $this->app->make(MenuRegistry::class);

        if (Panel::moduleEnabled('dashboard')) {
            $registry->add(
                MenuItem::make('dashboard', 'core::common.nav_dashboard')
                    ->icon('bi-grid-1x2')
                    ->route('dashboard.index')
                    ->active('dashboard.*')
                    ->order(10)
            );
        }

        if (Panel::moduleEnabled('users')) {
            $registry->add(
                MenuItem::make('user_management', 'users::users.menu_group')
                    ->icon('bi-people')
                    ->active(['users.*', 'roles.*'])
                    ->order(20)
                    ->children([
                        MenuItem::make('users_list', 'users::users.menu_users')
                            ->icon('bi-person-lines-fill')
                            ->route('users.index')
                            ->active('users.*')
                            ->permission('users.view')
                            ->badge(static function (): ?int {
                                try {
                                    $userModel = Panel::userModel();

                                    return $userModel::query()->count();
                                } catch (\Throwable) {
                                    return null;
                                }
                            }, 'primary')
                            ->order(10),
                        MenuItem::make('roles_list', 'users::users.menu_roles')
                            ->icon('bi-shield-lock')
                            ->route('roles.index')
                            ->active('roles.*')
                            ->permission('roles.view')
                            ->order(20),
                    ])
            );
        }

        $registry->add(
            MenuItem::make('settings', 'core::common.nav_settings')
                ->icon('bi-gear')
                ->active(['settings.*', 'media.*', 'menus.*', 'core.activity-logs.*'])
                ->order(80)
        );

        if (Panel::moduleEnabled('settings')) {
            $registry->addChild(
                'settings',
                MenuItem::make('general_settings', 'core::common.nav_general_settings')
                    ->icon('bi-sliders')
                    ->route('settings.general')
                    ->active('settings.general*')
                    ->permission('settings.manage')
                    ->order(5)
            );
        }

        if (Panel::moduleEnabled('media')) {
            $registry->addChild(
                'settings',
                MenuItem::make('media', 'core::common.nav_media')
                    ->icon('bi-folder2-open')
                    ->route('media.index')
                    ->active('media.*')
                    ->permission('media.view')
                    ->order(10)
            );
        }

        if (Panel::moduleEnabled('menus')) {
            $registry->addChild(
                'settings',
                MenuItem::make('menus', 'menus::menus.heading')
                    ->icon('bi-list-nested')
                    ->route('menus.index')
                    ->active('menus.*')
                    ->permission('menus.view')
                    ->order(20)
            );
        }

        if (Panel::moduleEnabled('settings')) {
            $registry->addChild(
                'settings',
                MenuItem::make('themes', 'core::common.nav_themes')
                    ->icon('bi-palette2')
                    ->route('settings.themes')
                    ->active('settings.themes*')
                    ->permission('settings.manage')
                    ->order(30)
            );
        }

        $registry->addChild(
            'settings',
            MenuItem::make('activity_logs', 'core::common.nav_activity_logs')
                ->icon('bi-clock-history')
                ->route('core.activity-logs.index')
                ->active('core.activity-logs.*')
                ->permission('activity_logs.view')
                ->order(40)
        );

        if ((bool) config('panel.docs.enabled', true)) {
            $registry->add(
                MenuItem::make('docs', 'core::common.nav_docs')
                    ->icon('bi-book')
                    ->route('core.docs')
                    ->active('core.docs')
                    ->target('_blank')
                    ->order(900)
            );
        }
    }

    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            Panel::packagePath('config/panel.php') => config_path('panel.php'),
            Panel::packagePath('config/media.php') => config_path('media.php'),
            Panel::packagePath('config/locales.php') => config_path('locales.php'),
            Panel::packagePath('config/themes.php') => config_path('themes.php'),
        ], 'panel-config');

        $this->publishes([
            Panel::packagePath('resources/dist') => public_path('vendor/gamino-panel'),
        ], 'panel-assets');

        $migrations = [];
        foreach (self::BUILT_IN_MODULES as $studly => $lower) {
            $dir = Panel::packagePath("src/Modules/{$studly}/database/migrations");
            if (is_dir($dir)) {
                $migrations[$dir] = database_path('migrations');
            }
        }
        $this->publishes($migrations, 'panel-migrations');

        $views = [];
        $langs = [];
        foreach (self::BUILT_IN_MODULES as $studly => $lower) {
            $viewDir = Panel::packagePath("src/Modules/{$studly}/resources/views");
            if (is_dir($viewDir)) {
                $views[$viewDir] = resource_path("views/vendor/{$lower}");
            }

            $langDir = Panel::packagePath("src/Modules/{$studly}/lang");
            if (is_dir($langDir)) {
                $langs[$langDir] = lang_path("vendor/{$lower}");
            }
        }

        $this->publishes($views, 'panel-views');
        $this->publishes($langs, 'panel-lang');

        $this->publishes([
            Panel::packagePath('stubs') => base_path('stubs/gamino-panel'),
        ], 'panel-stubs');
    }

    protected function registerDefaultSettings(): void
    {
        if (! Panel::moduleEnabled('settings')) {
            return;
        }

        DefaultSettingsRegistrar::register($this->app->make(SettingsRegistry::class));
    }

    protected function registerThemeViews(): void
    {
        $this->app->make(ThemeManager::class)->registerViewNamespace();
    }

    protected function registerDashboardDefaults(): void
    {
        if (! Panel::moduleEnabled('dashboard')) {
            return;
        }

        $dashboard = $this->app->make(DashboardRegistry::class);

        $dashboard->addStat(
            DashboardStat::make('total_users', 'dashboard::dashboard.stats.total_users')
                ->value(static function (): int {
                    $userModel = Panel::userModel();

                    return (int) $userModel::query()->count();
                })
                ->badge('dashboard::dashboard.stats.total_users_badge', 'success')
                ->icon('bi-people-fill')
                ->variant('primary')
                ->route('users.index')
                ->permission('users.view')
                ->order(10)
        );

        $dashboard->addStat(
            DashboardStat::make('active_modules', 'dashboard::dashboard.stats.active_modules')
                ->value(static function (): int {
                    $statusFile = base_path('modules_statuses.json');
                    if (is_file($statusFile)) {
                        $decoded = json_decode((string) file_get_contents($statusFile), true);
                        if (is_array($decoded)) {
                            return count(array_filter($decoded));
                        }
                    }

                    return 0;
                })
                ->badge('dashboard::dashboard.stats.active_modules_badge', 'info')
                ->icon('bi-boxes')
                ->variant('info')
                ->order(90)
        );
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InstallPanelCommand::class,
            MakeAdminCommand::class,
            MakeModuleCommand::class,
            MakeCrudCommand::class,
        ]);
    }
}
