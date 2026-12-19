# منوساز سایدبار و بردکرامب (`MenuRegistry` & `BreadcrumbManager`)

## ثبت منوی ماژول در سایدبار (تا ۳ سطح)

هر ماژول می‌تواند در متد `boot()` سرویس‌پروایدر خودش، منوهای خود را به `MenuRegistry` اضافه کند — بدون نیاز به ویرایش `sidebar.blade.php`:

```php
use Gamino\Panel\Modules\Core\Navigation\MenuItem;
use Gamino\Panel\Modules\Core\Navigation\MenuRegistry;

public function boot(): void
{
    parent::boot();

    $this->app->make(MenuRegistry::class)->add(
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
                    ->badge(fn () => \App\Models\User::count(), 'primary')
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
```

### افزودن زیرمنو به منوهای والد موجود (مثل «تنظیمات»)

با متد `addChild($parentId, MenuItem)` می‌توانید از هر ماژولی، زیرمنوی جدیدی به یک گروه منوی آماده (مانند `settings`) اضافه کنید (بدون وابستگی به ترتیب لود ماژول‌ها):

```php
$this->app->make(MenuRegistry::class)->addChild(
    'settings',
    MenuItem::make('media', 'core::common.nav_media')
        ->icon('bi-folder2-open')
        ->route('media.index')
        ->active('media.*')
        ->permission('media.view')
        ->order(10)
);
```

### جدول کامل متدها و تنظیمات `MenuItem`

| متد | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `MenuItem::make($id, $label)` | الزامی | شناسه یکتای آیتم و کلید ترجمه (یا متن مستقیم) برای عنوان منو |
| `->section(string)` | `'main'` | گروه نمایش در سایدبار (بخش‌بندی منوهای اصلی، تنظیمات و...) |
| `->icon(?string)` | `null` | کلاس آیکون Bootstrap (مثلاً `'bi-people'`) |
| `->route(string $name, array $params = [])` | `null` | اتصال منو به یک Route نام‌دار لاراول همراه با پارامترهای اختیاری |
| `->url(string)` | `null` | لینک مستقیم (خارجی یا مسیر ثابت)؛ در صورت تنظیم بر `route()` اولویت دارد |
| `->target(?string)` | `null` | ویژگی `target` تگ `<a>` (مثلاً `'_blank'` برای باز شدن در تب جدید) |
| `->active(string\|array)` | خودکار از `route` | الگوی تشخیص حالت فعال (مثلاً `'users.*'` یا `['users.*', 'roles.*']`) |
| `->permission(string\|array\|null)` | `null` | یک یا چند دسترسی Spatie Permission (نقش `super-admin` همیشه مجاز است و منوی والد بدون فرزند مجاز خودکار مخفی می‌شود) |
| `->badge(string\|int\|Closure\|null, string $variant = 'primary')` | `null` | شمارنده یا نشان کنار منو (عدد ثابت یا Closure زنده) با رنگ دلخواه (`primary`, `danger`, `success`, `warning`, `info`) |
| `->order(int)` | `100` | ترتیب نمایش در سایدبار (عدد کوچک‌تر بالاتر قرار می‌گیرد) |
| `->visibleWhen(Closure\|bool)` | `true` | شرط سفارشی نمایش یا مخفی‌سازی منو (`fn (?Authenticatable $user): bool => ...`) |
| `->children(array)` | `[]` | آرایه‌ای از زیرمنوهای `MenuItem` (پشتیبانی تا **۳ سطح** همراه با باز شدن خودکار هنگام فعال بودن فرزند) |

---

## سیستم بردکرامب هوشمند (`BreadcrumbManager`)

`<x-core::ui.page-header>` به‌صورت خودکار مسیر بردکرامب را از روی منوی فعال در `MenuRegistry` می‌سازد (مثلاً `داشبورد / مدیریت کاربران / کاربران`).

### افزودن آیتم به انتهای بردکرامب خودکار (در کنترلر)

```php
use App\Models\User;
use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Illuminate\Contracts\View\View;

public function edit(User $user, BreadcrumbManager $breadcrumbs): View
{
    $breadcrumbs->push($user->name, route('users.show', $user));
    $breadcrumbs->push(__('users::users.edit_title'));

    return view('users::users.edit', compact('user'));
}
```

### جایگزینی کامل بردکرامب (در Blade یا کنترلر)

```blade
<x-core::ui.page-header
  :title="$user->name"
  :breadcrumbs="[
    ['label' => 'داشبورد', 'url' => route('dashboard.index')],
    ['label' => 'کاربران', 'url' => route('users.index')],
    ['label' => $user->name],
  ]"
/>
```

### جدول کامل متدهای `BreadcrumbManager`

| متد | توضیح و کاربرد |
|---|---|
| `push(string $label, ?string $url = null)` | افزودن یک آیتم به انتهای مسیر بردکرامب خودکار (آیتم آخر به‌صورت خودکار بدون لینک رندر می‌شود) |
| `set(array $items)` | جایگزینی کامل مسیر خودکار با آرایه دلخواه `[['label' => '...', 'url' => '...'], ...]` |
| `reset()` | پاک‌سازی آیتم‌های اضافه‌شده و بازگشت به حالت خودکار |
| `resolve(?array $override = null)` | خروجی نهایی بردکرامب (شامل داشبورد + مسیر منوی فعال + آیتم‌های `push` شده) |

---

## سرویس تب‌باکس عمودی و افقی (`TabNav` & `TabItem`)

برای صفحاتی مثل **ویرایش، جزئیات و دسترسی‌های کاربر** (یا تنظیمات چندبخشی) می‌توانید بدون تکرار کد Blade، تب‌های ناوبری عمودی یا افقی را با سرویس `TabNav` بسازید و هر جا نیاز نبود از آن استفاده نکنید (مثلاً در صفحه افزودن کاربر نمایش داده نمی‌شود):

```php
use Gamino\Panel\Modules\Core\Navigation\TabItem;
use Gamino\Panel\Modules\Core\Navigation\TabNav;

$tabs = TabNav::make([
    TabItem::make('show', 'users::users.tabs.details')
        ->icon('bi-person-vcard')
        ->description('users::users.tabs.details_desc')
        ->route('users.show', ['user' => $user])
        ->permission('users.view')
        ->order(10),

    TabItem::make('edit', 'users::users.tabs.edit')
        ->icon('bi-pencil-square')
        ->route('users.edit', ['user' => $user])
        ->permission('users.update')
        ->order(20),

    TabItem::make('permissions', 'users::users.tabs.permissions')
        ->icon('bi-shield-check')
        ->route('users.permissions', ['user' => $user])
        ->permission('users.update')
        ->badge(fn (): int => $user->getAllPermissions()->count(), 'info')
        ->order(30),
])
    ->vertical()
    ->sticky()
    ->title($user->name)
    ->subtitle($user->email)
    ->icon('bi-person-circle');
```

و در ویو Blade کافی است محتوای صفحه را داخل `<x-core::ui.tab-layout>` قرار دهید:

```blade
<x-core::ui.tab-layout :tabs="$tabs">
  {{-- محتوای صفحه (فرم ویرایش، جزئیات، دسترسی‌ها و...) --}}
</x-core::ui.tab-layout>
```

> برای تغییر حالت نمایش در یک ویوی خاص، می‌توانید پراپ `orientation` را مستقیم روی کامپوننت بفرستید: `<x-core::ui.tab-layout :tabs="$tabs" orientation="horizontal">`.

### تنظیمات سراسری تب‌باکس (`config/panel.php`)

پیش‌فرض نمایش تب‌ها در کل پنل از بخش `tabs` در فایل `config/panel.php` (و متغیرهای `.env`) خوانده می‌شود:

```php
'tabs' => [
    'default_orientation' => env('CORE_TABS_ORIENTATION', 'vertical'), // 'vertical' | 'horizontal'
    'sticky' => (bool) env('CORE_TABS_STICKY', true),
    'sidebar_cols' => 'col-12 col-lg-3',
    'content_cols' => 'col-12 col-lg-9',
],
```

هر `TabNav` جدید به‌صورت خودکار این مقادیر را به ارث می‌برد و فقط در صورتی که متدهایی مانند `->horizontal()` یا `->vertical()` را صراحتاً صدا بزنید، مقدار همان صفحه Override می‌شود.

### جدول کامل تنظیمات `TabNav`

| متد | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `TabNav::make(array $items = [])` | `[]` | ساخت مجموعه تب‌ها |
| `->add(TabItem $item)` / `->items(array)` | — | افزودن تکی یا تنظیم یکجای آیتم‌ها |
| `->vertical()` / `->horizontal()` / `->orientation(string)` | `config('core.tabs.default_orientation')` (`'vertical'`) | حالت نمایش عمودی (ستون کنار محتوا) یا افقی (نوار بالای محتوا) |
| `->sidebarCols(string)` / `->contentCols(string)` | `config('core.tabs.sidebar_cols')` / `config('core.tabs.content_cols')` | عرض ستون تب‌ها و ستون محتوا در حالت عمودی |
| `->sticky(bool)` | `config('core.tabs.sticky')` (`true`) | چسبان ماندن تب‌باکس عمودی هنگام اسکرول صفحه در دسکتاپ |
| `->title(?string)` / `->subtitle(?string)` / `->icon(?string)` | `null` | هدر اختیاری بالای کادر تب‌باکس عمودی (مثلاً نام و ایمیل کاربر) |
| `->resolve(?Authenticatable $user = null)` | کاربر لاگین‌شده | فیلتر تب‌ها بر اساس `permission` و `visibleWhen` و مرتب‌سازی بر اساس `order` |

### جدول کامل متدهای `TabItem`

| متد | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `TabItem::make($key, $label)` | الزامی | کلید یکتا و عنوان (یا کلید ترجمه لاراول) تب |
| `->icon(?string)` | `null` | کلاس آیکون Bootstrap (`bi-*`) |
| `->description(?string)` | `null` | توضیح کوتاه زیر عنوان تب (در حالت عمودی) |
| `->route(string $name, array $params = [])` | `null` | اتصال تب به Route نام‌دار لاراول |
| `->url(string)` | `null` | لینک مستقیم دلخواه (بر `route` اولویت دارد) |
| `->active(bool\|string\|array)` | خودکار از `route` | تشخیص حالت فعال با boolean، نام Route یا آرایه‌ای از الگوها (`['users.permissions*']`) |
| `->badge(string\|int\|Closure\|null, string $variant = 'primary')` | `null` | شمارنده یا نشان زنده کنار تب (`primary`, `info`, `success`, `warning`, `danger`, `secondary`) |
| `->permission(string\|array\|null)` | `null` | کنترل دسترسی Spatie Permission (نقش `super-admin` همیشه دسترسی دارد) |
| `->visibleWhen(Closure\|bool)` | `true` | شرط سفارشی نمایش یا مخفی‌سازی تب |
| `->disabled(bool)` | `false` | غیرفعال کردن کلیک روی تب با ظاهر غیرفعال |
| `->target(?string)` | `null` | ویژگی `target` لینک (مثلاً `'_blank'`) |
| `->order(int)` | `100` | ترتیب نمایش تب (عدد کوچک‌تر بالاتر قرار می‌گیرد) |
