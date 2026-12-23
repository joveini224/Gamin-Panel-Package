<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Gamino\Panel\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DocsController extends Controller
{
    /**
     * Top-level documentation areas separating Admin Panel development from Frontend integration.
     *
     * @var array<int, array{
     *     key: string,
     *     title: string,
     *     icon: string,
     *     groups: array<int, array{
     *         group: string,
     *         icon: string,
     *         items: array<int, array{slug: string, title: string, file: string}>
     *     }>
     * }>
     */
    private const array AREAS = [
        [
            'key' => 'admin',
            'title' => 'پنل مدیریت',
            'icon' => 'bi-sliders',
            'groups' => [
                [
                    'group' => 'شروع و نصب پکیج',
                    'icon' => 'bi-rocket-takeoff',
                    'items' => [
                        ['slug' => 'getting-started', 'title' => 'شروع سریع و نصب پکیج', 'file' => 'docs/getting-started.md'],
                        ['slug' => 'package-and-publishing', 'title' => 'انتشار فایل‌ها (Publish) و Artisan', 'file' => 'docs/package-and-publishing.md'],
                        ['slug' => 'theme-and-colors', 'title' => 'تنظیمات تم و رنگ‌بندی', 'file' => 'docs/theme-and-colors.md'],
                    ],
                ],
                [
                    'group' => 'کامپوننت‌ها و رابط کاربری',
                    'icon' => 'bi-grid-1x2',
                    'items' => [
                        ['slug' => 'components', 'title' => 'کامپوننت‌های پایه (UI و فرم)', 'file' => 'docs/components.md'],
                        ['slug' => 'datatable-and-crud', 'title' => 'جدول (DataTable) و مولد CRUD', 'file' => 'docs/datatable-and-crud.md'],
                        ['slug' => 'navigation-and-breadcrumbs', 'title' => 'منوساز، تب‌باکس و بردکرامب', 'file' => 'docs/navigation-and-breadcrumbs.md'],
                        ['slug' => 'nested-tree', 'title' => 'کامپوننت درختی (Nested Tree)', 'file' => 'docs/nested-tree.md'],
                        ['slug' => 'dashboard-and-notifications', 'title' => 'داشبورد قابل توسعه و اعلان‌ها', 'file' => 'docs/dashboard-and-notifications.md'],
                        ['slug' => 'settings-and-models', 'title' => 'تنظیمات (Settings) و Traitهای مدل', 'file' => 'docs/settings-and-models.md'],
                    ],
                ],
                [
                    'group' => 'فایل منیجر و رسانه (Media)',
                    'icon' => 'bi-folder2-open',
                    'items' => [
                        ['slug' => 'media-config', 'title' => 'تنظیمات مدیا (config/media.php)', 'file' => 'docs/media-config.md'],
                        ['slug' => 'media-picker', 'title' => 'انتخابگر و مودال مدیا', 'file' => 'docs/media-picker.md'],
                        ['slug' => 'media-backend', 'title' => 'سرویس بک‌اند و اتصال به مدل‌ها', 'file' => 'docs/media-backend.md'],
                    ],
                ],
                [
                    'group' => 'امنیت، لاگ و اعتبارسنجی',
                    'icon' => 'bi-shield-check',
                    'items' => [
                        ['slug' => 'validation', 'title' => 'اعتبارسنجی یکپارچه (@validateRequest)', 'file' => 'docs/validation.md'],
                        ['slug' => 'value-encoding', 'title' => 'انکد شناسه‌ها و مقادیر (ValueCodec)', 'file' => 'docs/value-encoding.md'],
                        ['slug' => 'activity-logs', 'title' => 'گزارش فعالیت‌ها (Activity Log)', 'file' => 'docs/activity-logs.md'],
                        ['slug' => 'maintenance-and-honeypot', 'title' => 'حالت تعمیرات و ضداسپم (Honeypot)', 'file' => 'docs/maintenance-and-honeypot.md'],
                    ],
                ],
                [
                    'group' => 'نسخه‌ها (Versions)',
                    'icon' => 'bi-tag',
                    'items' => [
                        ['slug' => 'changelog', 'title' => 'فهرست همه نسخه‌ها', 'file' => 'docs/changelog.md'],
                        ['slug' => 'changelog-v1-2-0', 'title' => 'v1.2.0', 'file' => 'docs/releases/v1.2.0.md', 'badge' => 'جدید'],
                        ['slug' => 'changelog-v1-1-0', 'title' => 'v1.1.0', 'file' => 'docs/releases/v1.1.0.md'],
                        ['slug' => 'changelog-v1-0-0', 'title' => 'v1.0.0', 'file' => 'docs/releases/v1.0.0.md'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'frontend',
            'title' => 'فرانت‌اند',
            'icon' => 'bi-globe2',
            'groups' => [
                [
                    'group' => 'منوها، سئو و ناوبری',
                    'icon' => 'bi-list-nested',
                    'items' => [
                        ['slug' => 'frontend-menus', 'title' => 'نمایش و استفاده از منوها', 'file' => 'docs/frontend-menus.md'],
                        ['slug' => 'seo-and-sitemap', 'title' => 'سئو، Sitemap، Robots و Schema', 'file' => 'docs/seo-and-sitemap.md'],
                    ],
                ],
            ],
        ],
    ];

    public function index(?string $section = null): View
    {
        $allPages = [];
        $areasSummary = [];
        $areaPagesMap = [];

        foreach (self::AREAS as $area) {
            $firstSlug = $area['groups'][0]['items'][0]['slug'];
            $areasSummary[] = [
                'key' => $area['key'],
                'title' => $area['title'],
                'icon' => $area['icon'],
                'first_slug' => $firstSlug,
            ];

            $areaPages = [];
            foreach ($area['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    $entry = [
                        ...$item,
                        'group' => $group['group'],
                        'area_key' => $area['key'],
                        'area_title' => $area['title'],
                    ];
                    $allPages[] = $entry;
                    $areaPages[] = $entry;
                }
            }

            $areaPagesMap[$area['key']] = $areaPages;
        }

        $activeSlug = $section ?: $allPages[0]['slug'];
        $activePage = null;

        foreach ($allPages as $page) {
            if ($page['slug'] === $activeSlug) {
                $activePage = $page;
                break;
            }
        }

        if ($activePage === null) {
            abort(404);
        }

        $activeArea = null;
        foreach (self::AREAS as $area) {
            if ($area['key'] === $activePage['area_key']) {
                $activeArea = $area;
                break;
            }
        }

        $activeAreaPages = $areaPagesMap[$activePage['area_key']] ?? [];
        $areaIndex = 0;
        foreach ($activeAreaPages as $idx => $page) {
            if ($page['slug'] === $activePage['slug']) {
                $areaIndex = $idx;
                break;
            }
        }

        $prevPage = $areaIndex > 0 ? $activeAreaPages[$areaIndex - 1] : null;
        $nextPage = $areaIndex < count($activeAreaPages) - 1 ? $activeAreaPages[$areaIndex + 1] : null;

        $fullPath = $this->resolveDocPath($activePage['file']);
        $markdown = File::exists($fullPath) ? File::get($fullPath) : '';

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return view('core::docs', [
            'panelVersion' => Panel::VERSION,
            'areas' => $areasSummary,
            'activeArea' => $activeArea,
            'navigation' => $activeArea['groups'] ?? [],
            'activePage' => $activePage,
            'prevPage' => $prevPage,
            'nextPage' => $nextPage,
            'contentHtml' => $html,
            'searchIndex' => $this->buildSearchIndex($allPages),
        ]);
    }

    /**
     * Build a full-text searchable index of every page and section across all docs.
     *
     * @param  array<int, array{slug: string, title: string, file: string, group: string, area_key: string, area_title: string}>  $pages
     * @return array<int, array{group: string, page: string, heading: string, url: string, content: string}>
     */
    private function buildSearchIndex(array $pages): array
    {
        $entries = [];

        foreach ($pages as $page) {
            $path = $this->resolveDocPath($page['file']);
            if (! File::exists($path)) {
                continue;
            }

            $raw = File::get($path);
            $pageUrl = route('core.docs', ['section' => $page['slug']]);
            $lines = preg_split('/\R/', $raw) ?: [];

            $currentHeading = $page['title'];
            $currentAnchor = '';
            $headingCounter = 0;
            $buffer = [];
            $inCodeFence = false;
            $groupLabel = $page['area_title'].' / '.$page['group'];

            $flush = static function () use (&$entries, &$buffer, $page, $pageUrl, $groupLabel, &$currentHeading, &$currentAnchor): void {
                $plain = trim(preg_replace('/\s+/u', ' ', implode(' ', $buffer)) ?? '');
                if ($plain === '' && $currentHeading === '') {
                    return;
                }
                $entries[] = [
                    'group' => $groupLabel,
                    'page' => $page['title'],
                    'heading' => $currentHeading,
                    'url' => $pageUrl.($currentAnchor !== '' ? '#'.$currentAnchor : ''),
                    'content' => $plain,
                ];
                $buffer = [];
            };

            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '```')) {
                    $inCodeFence = ! $inCodeFence;

                    continue;
                }

                if (! $inCodeFence && preg_match('/^(#{2,3})\s+(.+)$/u', $line, $matches) === 1) {
                    $flush();
                    $headingCounter++;
                    $currentHeading = trim(str_replace(['`', '*', '_'], '', $matches[2]));
                    $currentAnchor = 'section-'.$headingCounter;

                    continue;
                }

                if (! $inCodeFence && preg_match('/^#\s+(.+)$/u', $line) === 1) {
                    continue;
                }

                $cleaned = trim(preg_replace('/[`*_#>|]+/u', ' ', $line) ?? '');
                if ($cleaned !== '' && $cleaned !== '---') {
                    $buffer[] = $cleaned;
                }
            }

            $flush();
        }

        return $entries;
    }

    private function resolveDocPath(string $relativeFile): string
    {
        $appPath = base_path($relativeFile);
        if (File::exists($appPath)) {
            return $appPath;
        }

        return Panel::packagePath($relativeFile);
    }
}
