<?php

namespace Gamino\Panel\Modules\Settings\Support;

use Gamino\Panel\Modules\Core\Themes\ThemeManager;

class DefaultSettingsRegistrar
{
    public static function register(SettingsRegistry $registry): void
    {
        $registry->registerTab(
            SettingTab::make('general', 'settings::settings.tabs.general')
                ->icon('bi-building')
                ->description('settings::settings.tabs.general_desc')
                ->order(10)
                ->fields([
                    SettingField::make('site_name', 'settings::settings.fields.site_name')
                        ->type('text')
                        ->translatable()
                        ->col('col-md-6'),
                    SettingField::make('site_tagline', 'settings::settings.fields.site_tagline')
                        ->type('text')
                        ->translatable()
                        ->col('col-md-6'),
                    SettingField::make('footer_about', 'settings::settings.fields.footer_about')
                        ->type('textarea')
                        ->rows(3)
                        ->translatable(),
                    SettingField::make('copyright', 'settings::settings.fields.copyright')
                        ->type('text')
                        ->translatable(),
                    SettingField::make('logo_light', 'settings::settings.fields.logo_light')
                        ->type('media')
                        ->col('col-md-4'),
                    SettingField::make('logo_dark', 'settings::settings.fields.logo_dark')
                        ->type('media')
                        ->col('col-md-4'),
                    SettingField::make('favicon', 'settings::settings.fields.favicon')
                        ->type('media')
                        ->col('col-md-4'),
                ])
        );

        $registry->registerTab(
            SettingTab::make('contact', 'settings::settings.tabs.contact')
                ->icon('bi-telephone')
                ->description('settings::settings.tabs.contact_desc')
                ->order(20)
                ->fields([
                    SettingField::make('phone', 'settings::settings.fields.phone')
                        ->type('text')
                        ->ltr()
                        ->col('col-md-4'),
                    SettingField::make('phone_secondary', 'settings::settings.fields.phone_secondary')
                        ->type('text')
                        ->ltr()
                        ->col('col-md-4'),
                    SettingField::make('email', 'settings::settings.fields.email')
                        ->type('email')
                        ->ltr()
                        ->col('col-md-4'),
                    SettingField::make('notification_email', 'settings::settings.fields.notification_email')
                        ->type('email')
                        ->ltr()
                        ->col('col-md-6')
                        ->hint('settings::settings.hints.notification_email'),
                    SettingField::make('address', 'settings::settings.fields.address')
                        ->type('textarea')
                        ->rows(2)
                        ->translatable(),
                    SettingField::make('working_hours', 'settings::settings.fields.working_hours')
                        ->type('text')
                        ->translatable(),
                    SettingField::make('map_embed', 'settings::settings.fields.map_embed')
                        ->type('textarea')
                        ->rows(3)
                        ->ltr()
                        ->hint('settings::settings.hints.map_embed'),
                ])
        );

        $registry->registerTab(
            SettingTab::make('social', 'settings::settings.tabs.social')
                ->icon('bi-share')
                ->description('settings::settings.tabs.social_desc')
                ->order(30)
                ->fields([
                    SettingField::make('instagram', 'settings::settings.fields.instagram')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('linkedin', 'settings::settings.fields.linkedin')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('telegram', 'settings::settings.fields.telegram')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('whatsapp', 'settings::settings.fields.whatsapp')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('twitter', 'settings::settings.fields.twitter')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('youtube', 'settings::settings.fields.youtube')->type('url')->ltr()->col('col-md-6'),
                    SettingField::make('aparat', 'settings::settings.fields.aparat')->type('url')->ltr()->col('col-md-6'),
                ])
        );

        $registry->registerTab(
            SettingTab::make('seo', 'settings::settings.tabs.seo')
                ->icon('bi-search')
                ->description('settings::settings.tabs.seo_desc')
                ->order(40)
                ->fields([
                    SettingField::make('default_meta_title', 'settings::settings.fields.default_meta_title')
                        ->type('text')
                        ->translatable(),
                    SettingField::make('default_meta_description', 'settings::settings.fields.default_meta_description')
                        ->type('textarea')
                        ->rows(3)
                        ->translatable(),
                    SettingField::make('default_meta_keywords', 'settings::settings.fields.default_meta_keywords')
                        ->type('tags')
                        ->translatable(),
                    SettingField::make('default_og_image', 'settings::settings.fields.default_og_image')
                        ->type('media'),
                    SettingField::make('head_scripts', 'settings::settings.fields.head_scripts')
                        ->type('textarea')
                        ->rows(4)
                        ->ltr()
                        ->hint('settings::settings.hints.head_scripts'),
                    SettingField::make('footer_scripts', 'settings::settings.fields.footer_scripts')
                        ->type('textarea')
                        ->rows(4)
                        ->ltr()
                        ->hint('settings::settings.hints.footer_scripts'),
                    SettingField::make('robots_txt', 'settings::settings.fields.robots_txt')
                        ->type('textarea')
                        ->rows(4)
                        ->ltr()
                        ->hint('settings::settings.hints.robots_txt'),
                ])
        );

        $systemFields = [
            SettingField::make('multilingual', 'settings::settings.fields.multilingual')
                ->type('switch')
                ->default((bool) config('locales.multilingual', false))
                ->hint('settings::settings.hints.multilingual'),
            SettingField::make('active_theme', 'settings::settings.fields.active_theme')
                ->type('select')
                ->default((string) config('themes.default', 'default'))
                ->options(static function (): array {
                    if (! app()->bound(ThemeManager::class)) {
                        return ['default' => 'Default'];
                    }

                    return app(ThemeManager::class)->options();
                })
                ->col('col-md-6'),
        ];

        foreach ((array) config('locales.supported', []) as $locCode => $locMeta) {
            $locName = (string) ($locMeta['native'] ?? strtoupper($locCode));
            $systemFields[] = SettingField::make("calendar_{$locCode}", __('settings::settings.fields.calendar_for', ['locale' => $locName]))
                ->type('select')
                ->default((string) ($locMeta['calendar'] ?? ($locCode === 'fa' ? 'jalali' : 'gregorian')))
                ->options([
                    'jalali' => __('settings::settings.calendars.jalali'),
                    'gregorian' => __('settings::settings.calendars.gregorian'),
                ])
                ->col('col-md-6');
        }

        $systemFields[] = SettingField::make('maintenance_mode', 'settings::settings.fields.maintenance_mode')
            ->type('switch')
            ->default(false)
            ->hint('settings::settings.hints.maintenance_mode');
        $systemFields[] = SettingField::make('maintenance_message', 'settings::settings.fields.maintenance_message')
            ->type('textarea')
            ->rows(3)
            ->translatable();

        $registry->registerTab(
            SettingTab::make('system', 'settings::settings.tabs.system')
                ->icon('bi-cpu')
                ->description('settings::settings.tabs.system_desc')
                ->order(50)
                ->fields($systemFields)
        );
    }
}
