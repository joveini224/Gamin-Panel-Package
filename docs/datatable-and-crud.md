# موتور جدول (`DataTable`)، صفحه جزئیات و مولد CRUD

## ۱. ساخت کلاس جدول (`DataTable`)

برای هر صفحه لیست یک کلاس ارث‌بری‌شده از `Gamino\Panel\Modules\Core\DataTable\DataTable` بسازید (مثلاً در `Modules/Shop/app/DataTables/ProductsTable.php`):

```php
<?php

namespace Modules\Users\DataTables;

use App\Models\User;
use Gamino\Panel\Modules\Core\DataTable\Action;
use Gamino\Panel\Modules\Core\DataTable\Column;
use Gamino\Panel\Modules\Core\DataTable\DataTable;
use Gamino\Panel\Modules\Core\DataTable\Filter;
use Illuminate\Database\Eloquent\Builder;

class UsersTable extends DataTable
{
    protected ?string $exportTitle = 'users-list';

    public function query(): Builder
    {
        return User::query()->with(['roles', 'media']);
    }

    public function columns(): array
    {
        return [
            Column::make('id', '#')->sortable()->ltr()->align('center'),
            Column::avatar('name', 'کاربر')
                ->sortByFields(['name' => 'نام', 'email' => 'ایمیل'])
                ->src(fn (User $u) => $u->avatarUrl('thumb'))
                ->subtitle(fn (User $u) => $u->email),
            Column::badges('roles', 'نقش‌ها')
                ->resolve(fn (User $u) => $u->roles->pluck('name')->all())
                ->autoColors()
                ->colors(['super-admin' => 'danger']),
            Column::date('created_at', 'تاریخ عضویت')->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::text('name', __('users::users.fields.name'))
                ->rules(['string', 'min:2', 'max:100']), // اعتبارسنجی هنگام کلیک روی «اعمال» (فرانت + بک‌اند)
            Filter::text('email', __('users::users.fields.email'))
                ->rules(['email'], ['email' => __('users::users.validation.email_format')]),
            Filter::select('status', 'وضعیت', ['verified' => 'تأیید شده', 'unverified' => 'در انتظار']),
            Filter::date('created_at', 'تاریخ عضویت')->rules(['date']),
        ];
    }

    public function rowActions(): array
    {
        return [
            Action::view(fn (User $u) => route('users.show', $u))
                ->permission('users.view')
                ->hoverTone('info'),      // رنگ هایلایت هاور در منوی کشویی: primary | info | success | warning | danger | secondary
            Action::edit(fn (User $u) => route('users.edit', $u))
                ->permission('users.update')
                ->hoverTone('primary'),
            Action::delete(fn (User $u) => route('users.destroy', $u))
                ->permission('users.delete')
                ->hoverTone('danger')
                ->visibleWhen(fn (User $u) => $u->id !== auth()->id())
                ->confirm(fn (User $u) => "حذف {$u->name}؟"),
        ];
    }
}
```

### ترکیب چند ستون با حفظ عنوان‌ها و مرتب‌سازی مستقل (`Column::stack`)

با `Column::stack([...])` می‌توانید دو یا چند ستون کاملاً مستقل (با هر نوع و ویژگی مجزا مثل `avatar`، `image`، `badge`، `badges`، `boolean`، `date`، `text` و `format`) را بدون نیاز به عنوان واحد ترکیب کنید. در هدر جدول، عنوان هر زیرستون کنار هم نمایش داده می‌شود (`نام ↕ / ایمیل ↕ / نقش‌ها`) و هر زیرستونی که `->sortable()` داشته باشد مرتب‌سازی مستقل خودش را حفظ می‌کند:

```php
Column::stack([
    Column::make('name', 'نام و نام خانوادگی')->sortable(),
    Column::make('email', 'ایمیل')->sortable()->ltr(),
    Column::badges('roles', 'نقش‌ها')
        ->resolve(fn (User $u) => $u->roles->pluck('name')->all())
        ->autoColors(),
])
// گزینه‌های اختیاری چیدمان:
// ->inline()         // نمایش زیرستون‌ها کنار هم به جای زیر هم
// ->showSubLabels()  // نمایش عنوان هر زیرستون کنار مقدارش (مثلاً ایمیل: ...)
```

> برای ستون‌هایی که از قبل دو فیلد نمایش می‌دهند (مثل `Column::avatar(...)->subtitle(...)`) می‌توانید با `->sortByFields(['name' => 'نام', 'email' => 'ایمیل'])` چند گزینه مرتب‌سازی مستقل در هدر همان ستون اضافه کنید.

### مدیریت رنگ و برچسب در ستون‌های `Column::badge` و `Column::badges`

برای جلوگیری از نوشتن دستی رنگ به ازای تک‌تک آیتم‌ها (به‌ویژه در لیست‌های پرتعداد یا داینامیک مثل نقش‌ها، تگ‌ها و دسته‌بندی‌ها)، ۴ روش پشتیبانی می‌شود:

1. **یک رنگ ثابت برای همه (`->color(...)`):**
```php
Column::badges('tags', 'تگ‌ها')->color('info')
```

2. **رنگ‌بندی خودکار و ثابت بر اساس مقدار (`->autoColors()`):** هر مقدار همیشه یک رنگ ثابت از پالت استاندارد می‌گیرد و در صورت نیاز می‌توانید فقط ۱ یا ۲ مورد خاص را با `->colors([...])` override کنید:
```php
Column::badges('roles', 'نقش‌ها')
    ->resolve(fn (User $u) => $u->roles->pluck('name')->all())
    ->autoColors() // یا پالت دلخواه: ->autoColors(['primary', 'info', 'success'])
    ->colors(['super-admin' => 'danger'])
```

3. **تعیین رنگ و برچسب داینامیک با Closure (`->colorUsing(...)` و `->labelUsing(...)`):** مناسب برای خواندن رنگ از دیتابیس یا منطق سفارشی:
```php
Column::badge('status', 'وضعیت')
    ->colorUsing(fn ($value, $record) => $record->status_color ?? 'secondary')
    ->labelUsing(fn ($value, $record) => __("orders.status.{$value}"))
```

4. **پشتیبانی خودکار از PHP Enum:** اگر فیلد مدل به یک `Enum` کست شده باشد که متدهای `color(): string` و `label(): string` دارد، `Column::badge('status')` بدون نیاز به هیچ تنظیم اضافی رنگ و برچسب آن را می‌خواند:
```php
Column::badge('status', 'وضعیت')->sortable()
```

### نمایش در کنترلر و Blade (همراه با خروجی Excel / PDF / Print)

```php
public function index(Request $request, UsersTable $table)
{
    if ($export = $table->handleExportIfRequested($request)) {
        return $export;
    }

    return view('users::users.index', ['table' => $table]);
}
```

```blade
<x-core::datatable.view :table="$table" />
```

---

## ۲. منابع داده (`EloquentSource`, `CollectionSource`, `ApiSource`)

علاوه بر کوئری Eloquent، می‌توانید در متد `source()` منبع داده دلخواه بدهید:

```php
// کالکشن یا آرایه در حافظه
public function source(): DataSource
{
    return CollectionSource::make($items);
}

// دریافت داده از API سرور دیگر
public function source(): DataSource
{
    return ApiSource::make(function (TableState $state): ApiResult {
        $res = Http::get('https://api.example.com/items', [
            'search' => $state->search,
            'sort' => $state->sortBy,
            'dir' => $state->sortDir,
            'page' => $state->page,
            'per_page' => $state->perPage,
            ...$state->filters,
        ])->json();

        return ApiResult::make($res['data'], $res['total'], $state->page, $state->perPage);
    });
}
```

### حالت ساده/فشرده (`simple`)، ذخیره فیلترها در Session و حالت لایو (`live` / `poll`)

- **آدرس تمیز (بدون پارامتر GET در URL):** تمام فیلترها، مرتب‌سازی، تعداد نمایش و صفحه فعلی به‌صورت پیش‌فرض با درخواست `POST` در **Session اختصاصی همان جدول** (`md5(class + queryPrefix)`) ذخیره می‌شوند؛ بنابراین آدرس مرورگر همیشه تمیز می‌ماند (مثلاً `/admin/users`) و هیچ تداخلی بین لیست‌های مختلف (مثل کاربران و نقش‌ها) یا دو جدول در یک صفحه رخ نمی‌دهد.
- **حالت لایو (`live = true`):** اعمال فیلترها، حذف تکی هر Badge (`×`)، مرتب‌سازی، تغییر تعداد در صفحه و صفحه‌بندی بدون رفرش کل صفحه انجام می‌شوند:

```php
// غیرفعال‌سازی ذخیره در Session (در صورت نیاز به پارامتر GET در URL)
$table->persistInSession(false);

// غیرفعال‌سازی حالت لایو (ارسال کلاسیک با رفرش صفحه)
$table->live(false);

// فعال‌سازی رفرش خودکار دوره‌ای (مثلاً هر ۳۰ ثانیه برای لیست سفارش‌ها یا تیکت‌ها)
$table->live()->poll(30);

// تغییر حالت دکمه‌های عملیاتی هر ردیف (پشت هم 'buttons' یا منوی کشویی 'dropdown')
$table->rowActionsStyle('dropdown'); // یا $table->rowActionsDropdown();
// همچنین در کلاس جدول می‌توانید تعریف کنید: protected string $rowActionsStyle = 'dropdown';

// حالت ساده/فشرده برای مودال‌ها و تب‌ها
$table->simple()
      ->searchable(true)   // جستجوی زنده بدون رفرش
      ->paginate(true)     // صفحه‌بندی زنده بدون رفرش
      ->perPage(5)
      ->queryPrefix('orders'); // جلوگیری از تداخل چند جدول در یک صفحه
```

### جدول کامل تنظیمات کلاس `DataTable` (پراپرتی‌ها و متدهای زنجیره‌ای)

همه تنظیمات زیر را می‌توانید هم به‌صورت `protected` در کلاس جدول تعریف کنید و هم به‌صورت زنجیره‌ای روی نمونه `$table` صدا بزنید:

| متد / پراپرتی | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `simple(bool)` / `$isSimple` | `false` | حالت فشرده و مینیمال (مناسب مودال‌ها و تب‌ها): کارت، جستجو، خروجی، چک‌باکس و صفحه‌بندی را یکجا خاموش می‌کند (هرکدام را می‌توانید بعدش مجدد روشن کنید) |
| `card(bool)` / `$showCard` | `true` | نمایش یا عدم نمایش کادر کارت (`card`) دور جدول |
| `searchable(bool)` / `$isSearchable` | `false` | فعال/غیرفعال‌سازی فیلد جستجوی عمومی در نوار ابزار (توصیه می‌شود به جای آن فیلترهای مشخص در `filters()` تعریف کنید) |
| `searchPlaceholder(?string)` / `$searchPlaceholder` | `null` | متن راهنمای دلخواه برای فیلد جستجوی عمومی |
| `exportable(bool)` / `$isExportable` | `true` | نمایش یا مخفی‌سازی دکمه کشویی خروجی (Excel / CSV / PDF / پرینت برای صفحه فعلی و کل نتایج) |
| `exportTitle(string)` / `$exportTitle` | `null` | نام پایه فایل‌های خروجی اکسل/CSV و عنوان فایل PDF/پرینت |
| `selectable(bool)` / `$isSelectable` | `true` | نمایش ستون چک‌باکس انتخاب ردیف‌ها (فقط زمانی فعال می‌شود که `bulkActions()` حداقل یک عملیات داشته باشد) |
| `paginate(bool)` / `$isPaginated` | `true` | فعال/غیرفعال‌سازی صفحه‌بندی و انتخاب تعداد نمایش در صفحه |
| `perPage(int)` / `$defaultPerPage` | `15` | تعداد پیش‌فرض رکورد در هر صفحه (اگر در لیست `perPageOptions` نباشد خودکار اضافه می‌شود) |
| `$perPageOptions` | `[10, 15, 25, 50, 100]` | گزینه‌های منوی انتخاب تعداد نمایش در صفحه |
| `$defaultSortBy` / `$defaultSortDir` | `'id'` / `'desc'` | ستون و جهت (`asc` یا `desc`) مرتب‌سازی پیش‌فرض |
| `live(bool)` / `$isLive` | `true` | انجام تمام عملیات جدول (فیلتر، مرتب‌سازی، صفحه‌بندی، حذف badge) با AJAX بدون رفرش کل صفحه |
| `persistInSession(bool)` / `$persistInSession` | `true` | ذخیره وضعیت جدول در Session اختصاصی (`POST`) برای تمیز ماندن URL بدون پارامتر GET |
| `poll(?int $seconds)` / `$pollInterval` | `null` | رفرش خودکار جدول در بازه زمانی مشخص (مثلاً `30` ثانیه) در حالت لایو |
| `rowActionsStyle(string)` / `rowActionsDropdown(bool)` | `'buttons'` | نحوه نمایش دکمه‌های عملیاتی هر ردیف: `'buttons'` (دکمه‌های کنار هم) یا `'dropdown'` (منوی کشویی «عملیات») |
| `queryPrefix(string)` / `$queryPrefix` | `''` | پیشوند یکتا برای جلوگیری از تداخل چند جدول هم‌زمان در یک صفحه (در Session و URL) |
| `$recordKey` | `'id'` | نام فیلد کلید یکتای هر رکورد (برای چک‌باکس عملیات گروهی) |
| `$emptyText` | `null` | متن دلخواه هنگام خالی بودن لیست (در صورت `null` از ترجمه پیش‌فرض استفاده می‌شود) |

---

### جدول کامل انواع و متدهای ستون (`Column`)

**انواع سازنده‌های ستون:**

| متد سازنده | توضیح و کاربرد |
|---|---|
| `Column::make($key, $label)` | ستون متنی استاندارد |
| `Column::avatar($key, $label)` | نمایش آواتار گرد کنار نام (و زیرعنوان اختیاری) |
| `Column::image($key, $label)` | نمایش تصویر بندانگشتی (Thumbnail) |
| `Column::badge($key, $label)` | نمایش یک نشان (Badge) رنگی برای وضعیت |
| `Column::badges($key, $label)` | نمایش مجموعه‌ای از Badgeها (آرایه/کالکشن مثل نقش‌ها یا تگ‌ها) |
| `Column::boolean($key, $label)` | نمایش بله/خیر به‌صورت Badge سبز/خاکستری |
| `Column::date($key, $label, $format)` | نمایش تاریخ با فرمت دلخواه (پیش‌فرض `Y-m-d H:i` و خودکار LTR) |
| `Column::stack([...])` | ترکیب ۲ یا چند ستون مستقل در یک ستون بدون عنوان واحد، با حفظ عنوان کنار هم و مرتب‌سازی مستقل |

**متدهای تنظیم هر `Column`:**

| متد | توضیح و کاربرد |
|---|---|
| `->label(string)` | تغییر عنوان ستون در هدر جدول |
| `->sortable(bool\|string\|Closure)` | فعال‌سازی مرتب‌سازی ۳حالته (`نزولی ← صعودی ← خروج از مرتب‌سازی`): `true` (بر اساس کلید ستون)، نام ستون دیتابیس (`'users.name'`) یا `Closure(Builder $q, string $dir)` سفارشی |
| `->sortByFields(array)` | افزودن چند دکمه مرتب‌سازی مستقل در هدر یک ستون (مثل `['name' => 'نام', 'email' => 'ایمیل']`) |
| `->searchable(bool\|string\|Closure)` | شرکت دادن ستون در جستجوی عمومی (با ستون دیتابیس یا Closure سفارشی) |
| `->resolve(Closure)` | استخراج سفارشی مقدار خام از رکورد (مناسب روابط مثل `$u->roles->pluck('name')->all()`) |
| `->format(Closure)` | رندر HTML کاملاً اختصاصی برای سلول (`fn ($record) => '...'`) |
| `->exportable(bool)` | نمایش یا حذف ستون در خروجی‌های اکسل/CSV/PDF (برای `avatar` و `image` پیش‌فرض `false` است) |
| `->exportFormat(Closure)` | تعیین متن اختصاصی ستون هنگام خروجی گرفتن |
| `->src(Closure)` | آدرس تصویر برای `Column::avatar` و `Column::image` |
| `->fallback(Closure)` | متن جایگزین (حروف اول نام) برای `Column::avatar` وقتی تصویر ندارد |
| `->subtitle(Closure)` | متن خط دوم زیر نام در `Column::avatar` |
| `->size(int)` / `->rounded(bool)` | ابعاد تصویر به پیکسل (پیش‌فرض `40`) و گرد بودن گوشه‌ها در `Column::image` |
| `->color(string)` | یک رنگ ثابت برای تمام Badgeهای این ستون (`primary`, `info`, `success`, `warning`, `danger`, `secondary`) |
| `->colors(array)` | نگاشت دستی مقدار به رنگ (مثلاً `['super-admin' => 'danger']`)؛ به‌عنوان override هم کار می‌کند |
| `->autoColors(?array $palette)` | رنگ‌بندی خودکار و ثابت بر اساس مقدار از پالت استاندارد (یا پالت دلخواه) برای آیتم‌های پرتعداد/داینامیک |
| `->colorUsing(Closure)` | تعیین داینامیک رنگ هر Badge با `fn ($value, $record): string` |
| `->labels(array)` / `->labelUsing(Closure)` | ترجمه یا فرمت‌دهی متن نمایشی هر Badge (نگاشت آرایه‌ای یا Closure) |
| `->ltr(bool)` | نمایش چپ‌به‌راست برای ایمیل، کد، موبایل و تاریخ |
| `->align(string)` | تراز محتوای ستون: `'start'`، `'center'` یا `'end'` |
| `->inline(bool)` / `->showSubLabels(bool)` | مخصوص `Column::stack`: نمایش زیرستون‌ها کنار هم (`inline`) یا نمایش عنوان کنار هر زیرمقدار (`showSubLabels`) |

---

### جدول کامل انواع و متدهای فیلتر (`Filter`)

| متد | توضیح و کاربرد |
|---|---|
| `Filter::text($key, $label)` | فیلد متنی (جستجوی `LIKE` در Eloquent و `contains` در Collection) |
| `Filter::select($key, $label, $options)` | لیست کشویی انتخابی (مقایسه دقیق `=` با گزینه انتخاب‌شده) |
| `Filter::date($key, $label)` | انتخابگر تاریخ (`whereDate` در Eloquent) |
| `->column(string)` | نام ستون دیتابیس در صورتی که با `$key` فیلتر متفاوت باشد |
| `->placeholder(string)` | متن راهنما یا گزینه پیش‌فرض («همه موارد») |
| `->options(array)` | تعیین یا جایگزینی گزینه‌های فیلتر `select` (`['value' => 'عنوان']`) |
| `->applyQuery(Closure)` | کوئری سفارشی Eloquent (`fn (Builder $q, mixed $val) => ...`) مثلاً برای `whereHas` |
| `->applyCollection(Closure)` | منطق فیلتر سفارشی برای `CollectionSource` (`fn (Collection $items, mixed $val) => ...`) |
| `->rules($rules, $messages = [])` | قواعد اعتبارسنجی لاراول (و پیام‌های اختصاصی اختیاری)؛ هنگام کلیک روی «اعمال» هم در فرانت و هم در بک‌اند بررسی می‌شود |

---

### جدول کامل دکمه‌های عملیاتی (`Action` و `BulkAction`)

**دکمه‌های هدر و ردیف (`Action`):**

| متد | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `Action::make($key, $label)` | — | ساخت دکمه عملیاتی سفارشی |
| `Action::create($url, $label)` | `primary` / `bi-plus-lg` | دکمه آماده «افزودن» برای `headerActions()` |
| `Action::view($url, $label)` | `hoverTone: info` / `bi-eye` | دکمه آماده «جزئیات» برای `rowActions()` |
| `Action::edit($url, $label)` | `hoverTone: primary` / `bi-pencil-square` | دکمه آماده «ویرایش» برای `rowActions()` |
| `Action::delete($url, $label)` | `DELETE` / `hoverTone: danger` / تاییدیه | دکمه آماده «حذف» با متد `DELETE` و پنجره تاییدیه SweetAlert |
| `->label(string)` / `->icon(?string)` | — | عنوان و کلاس آیکون Bootstrap (`bi-*`) |
| `->variant(string)` | `'light-subtle-border'` | رنگ دکمه در حالت `buttons` (`primary`, `outline-primary`, `outline-danger`, ...) |
| `->hoverTone(?string)` | خودکار از `variant` | رنگ هایلایت هنگام هاور در حالت `dropdown`: `primary`, `info`, `success`, `warning`, `danger`, `secondary` |
| `->method(string)` | `'GET'` | متد HTTP (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`) — برای غیر `GET` فرم CSRF خودکار ساخته می‌شود |
| `->url(string\|Closure)` | — | آدرس ثابت یا Closure با دریافت رکورد ردیف (`fn ($record) => route(...)`) |
| `->permission(string\|array\|null)` | `null` | بررسی دسترسی Spatie Permission (نقش `super-admin` همیشه مجاز است) |
| `->visibleWhen(Closure\|bool)` | `true` | شرط نمایش دکمه به ازای هر رکورد (مثلاً مخفی کردن حذف برای کاربر لاگین‌شده) |
| `->confirm(string\|Closure\|null)` | `null` | نمایش پنجره تأییدیه پیش از اجرا با متن ثابت یا داینامیک |
| `->target(?string)` | `null` | ویژگی `target` لینک (مثلاً `'_blank'`) |

**عملیات گروهی (`BulkAction`):**

| متد | توضیح و کاربرد |
|---|---|
| `BulkAction::make($key, $label, $url)` | ساخت عملیات گروهی سفارشی (شناسه‌های انتخاب‌شده در آرایه `ids[]` ارسال می‌شوند) |
| `BulkAction::delete($url, $label)` | عملیات آماده «حذف گروهی» با متد `DELETE` و پیام تأییدیه |
| `->icon(?string)` / `->variant(string)` | آیکون و رنگ دکمه در نوار عملیات گروهی |
| `->method(string)` | متد HTTP (پیش‌فرض `'DELETE'`) |
| `->permission(string\|array\|null)` | کنترل دسترسی Spatie |
| `->confirm(?string)` | پیام تأییدیه قبل از ارسال گروهی |

---

## ۳. کامپوننت‌های صفحه جزئیات (`x-core::detail.*`)

```blade
<x-core::detail.section title="اطلاعات حساب" icon="bi-person-badge">
  <x-core::detail.field label="آواتار" type="avatar" :value="$avatarUrl" :avatar-name="$user->name" col="col-12" />
  <x-core::detail.field label="ایمیل" :value="$user->email" :ltr="true" :copyable="true" />
  <x-core::detail.field label="وضعیت" type="badge" value="verified" :colors="['verified' => 'success']" />
  <x-core::detail.field label="نقش‌ها" type="badges" :value="$roleNames" />
  <x-core::detail.field label="توضیحات" type="description" :value="$bio" col="col-12" />
  <x-core::detail.field label="تاریخ عضویت" type="date" :value="$user->created_at" />
</x-core::detail.section>
```

### ویژگی‌های (Props) کامپوننت‌های `detail`

**`<x-core::detail.section>`:**
- `title`: عنوان بخش (کارت)
- `subtitle`: زیرعنوان اختیاری
- `icon`: آیکون Bootstrap (`bi-*`)

**`<x-core::detail.field>`:**

| ویژگی | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `label` | الزامی | عنوان فیلد |
| `value` | `null` | مقدار فیلد (متن، آدرس تصویر، تاریخ، بولین یا آرایه برای `badges`) |
| `type` | `'text'` | نوع نمایش: `text`, `avatar`, `image`, `badge`, `badges`, `boolean`, `description`, `date` |
| `variant` | `'primary'` | رنگ پیش‌فرض Badge در صورت نبود کلید در `colors` |
| `colors` | `[]` | نگاشت مقدار به رنگ برای `badge` و `badges` |
| `labels` | `[]` | نگاشت مقدار به متن نمایشی برای `badge` و `badges` |
| `ltr` | `false` | نمایش چپ‌به‌راست (برای ایمیل، شماره تماس، کد) |
| `copyable` | `false` | افزودن دکمه کپی سریع کنار مقدار متنی |
| `fallback` | `'—'` | متن جایگزین در صورت خالی بودن مقدار |
| `avatarName` | `null` | نام نمایشی کنار آواتار در حالت `type="avatar"` |
| `col` | `'col-12 col-md-6'` | کلاس ستون‌بندی Bootstrap (مثلاً `'col-12'` برای عرض کامل) |
| `dateFormat` | `'Y-m-d H:i'` | فرمت نمایش تاریخ در حالت `type="date"` |

---

## ۴. دستور Artisan مولد ماژول و CRUD (`panel:make-crud`)

الگوی کلی دستور:

```bash
php artisan panel:make-crud {Module} {Entity} [--table=...] [--icon=...] [--tabs] [--force]
```

- **`{Module}`**: نام ماژول (مثلاً `Shop` یا `Content`). یک ماژول می‌تواند چند CRUD مختلف داشته باشد (`Product`، `Category`، `Order`).
- **`{Entity}`**: نام مفرد مدل/موجودیت (مثلاً `Product` یا `Post`).

بسته به وضعیت جدول در دیتابیس، فقط **یکی** از دو حالت زیر را اجرا کنید:

### حالت ۱: ساخت CRUD جدید از صفر (وقتی جدول هنوز وجود ندارد)

```bash
php artisan panel:make-crud Shop Product --icon=bi-box-seam --tabs
composer dump-autoload   # فقط اگر ماژول Shop تازه ساخته شده باشد
php artisan migrate
```

### حالت ۲: ساخت CRUD بر اساس جدول موجود در دیتابیس (`--table=`)

```bash
php artisan panel:make-crud Shop Product --table=products --icon=bi-box-seam --tabs
composer dump-autoload   # فقط اگر ماژول Shop تازه ساخته شده باشد
```

در این حالت، دستور ستون‌های جدول `products` را از دیتابیس می‌خواند و به‌صورت خودکار Model، FormRequestها، `ProductsTable`، Controller، ویوهای `index/create/edit/show`، ترجمه‌های `fa/en` و Routeها را می‌سازد *(بدون ساخت Migration جدید)*. تمام فایل‌های تولیدشده کدهای استاندارد و کاملاً قابل ویرایش هستند و برای سفارشی‌سازی قالب آن‌ها می‌توانید دستور `php artisan vendor:publish --tag=panel-stubs` را بزنید تا در مسیر `stubs/gamino-panel/` منتشر شوند.

### جدول آرگومان‌ها و آپشن‌های `panel:make-crud`

| آرگومان / آپشن | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `module` | الزامی | نام ماژول به صورت PascalCase (مثلاً `Shop`). اگر وجود نداشته باشد خودکار ساخته می‌شود |
| `entity` | الزامی | نام مفرد موجودیت (مثلاً `Product`) که مدل، کنترلر، جدول و Routeهای آن ساخته می‌شود |
| `--table=` | جمع snake_case موجودیت | نام جدول موجود در دیتابیس برای خواندن خودکار ستون‌ها و ساخت فیلدها، ستون‌ها و قوانین ولیدیشن (بدون ساخت Migration) |
| `--icon=` | `bi-grid` | آیکون Bootstrap برای ثبت منوی این موجودیت در سایدبار |
| `--tabs` | `false` | ساخت کلاس `Modules/{Module}/app/Support/{Entity}Tabs.php` برای تب‌بندی صفحات نمایش/ویرایش |
| `--force` | `false` | بازنویسی فایل‌های قبلی در صورت وجود |
