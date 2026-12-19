# شروع سریع، نصب پکیج و ساختار پنل

پنل مدیریت **Gamino Panel** (`gamino/panel`) بر پایه **Laravel**، معماری ماژولار (`nwidart/laravel-modules`) و **Bootstrap 5.3** با پشتیبانی بومی دوجهته (**RTL / LTR**) و دو پوسته (**روشن / تاریک**) طراحی شده است.

---

## مراحل کامل نصب پکیج در پروژه لاراول جدید

برای اینکه پنل از همان بار اول کامل و بدون خطا بالا بیاید، مراحل زیر را به ترتیب انجام دهید:

### ۱. تنظیم `.env` و ساخت دیتابیس

ابتدا مطمئن شوید دیتابیس پروژه ساخته شده و مقادیر `APP_URL` و `DB_*` در فایل `.env` معتبر هستند (مقدار `APP_URL` نباید فاصله یا کاراکتر غیرمجاز مثل `_` در هاست داشته باشد):

```dotenv
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=root
DB_PASSWORD=

# تنظیمات اختیاری پنل
GAMINO_PANEL_PREFIX=admin
CORE_THEME_MODE=light
CORE_THEME_ACCENT=indigo
CORE_TABS_ORIENTATION=vertical
CORE_TABS_STICKY=true
```

### ۲. نصب پکیج با Composer

اگر پکیج را از مخزن محلی (`path`) نصب می‌کنید، ابتدا این بخش را به `composer.json` پروژه لاراول اضافه کنید:

```json
"repositories": [
    {
        "type": "path",
        "url": "D:/laragon/www/Gamino-Panel/packages/gamino/panel",
        "options": {
            "symlink": true
        }
    }
]
```

سپس پکیج را نصب کنید:

```bash
composer require gamino/panel:@dev
```

> پس از انتشار پکیج روی Packagist یا ریپوی Git خصوصی، کافی است دستور `composer require gamino/panel` را اجرا کنید.

### ۳. افزودن Trait به مدل `User` (قبل از `panel:install`)

پیش از اجرای دستور نصب، در فایل `app/Models/User.php` پروژه میزبان، Trait واحد `InteractsWithPanel` را اضافه کنید (این Trait شامل `HasRoles`، `HasMedia`، `HasEncodedId` و متد `avatarUrl()` است تا در مرحله بعد نقش `super-admin` خودکار به کاربر اول داده شود):

```php
use Gamino\Panel\Support\Concerns\InteractsWithPanel;

class User extends Authenticatable
{
    use HasFactory, InteractsWithPanel, Notifiable;
}
```

### ۴. تنظیم مسیر ریدایرکت در `bootstrap/app.php` (توصیه‌شده)

در فایل `bootstrap/app.php` پروژه میزبان، مسیر ریدایرکت مهمان و کاربر لاگین‌شده را روی پنل تنظیم کنید:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->redirectGuestsTo(fn () => route('login'));
    $middleware->redirectUsersTo(fn () => route('dashboard.index'));
})
```

### ۵. اجرای دستور نصب (`panel:install`)

```bash
php artisan panel:install
```

این دستور به‌صورت خودکار کارهای زیر را انجام می‌دهد:
- انتشار کانفیگ و مایگریشن‌های `spatie/laravel-permission` و `nwidart/laravel-modules` (در صورت نبود)
- انتشار فایل‌های تنظیمات پنل (`config/panel.php`، `config/media.php` و `config/locales.php`)
- انتشار فایل‌های CSS/JS آماده پنل به مسیر `public/vendor/gamino-panel`
- ایجاد لینک `storage:link`
- اجرای مایگریشن‌ها (`migrate`)
- اجرای Seeder نقش‌ها و دسترسی‌های پیش‌فرض (`super-admin`, `admin`, `user`)
- ساخت کاربر ادمین اولیه با نقش `super-admin` (در صورت خالی بودن جدول کاربران)

آپشن‌های اختیاری دستور نصب:
- `--force`: بازنویسی فایل‌های کانفیگ منتشرشده
- `--skip-migrate`: رد کردن اجرای مایگریشن‌ها
- `--skip-seed`: رد کردن اجرای Seeder دسترسی‌ها
- `--no-admin`: رد کردن ساخت کاربر ادمین اولیه

### ۶. اجرا و ورود به پنل

```bash
php artisan serve
```

سپس وارد آدرس `http://127.0.0.1:8000/admin/login` (یا پیشوند دلخواه شما در `GAMINO_PANEL_PREFIX`) شوید.

> **نکته:** اگر سهواً `panel:install` را قبل از اضافه کردن `InteractsWithPanel` اجرا کردید و منوهای کاربران/مدیا/منوها در سایدبار دیده نمی‌شوند، پس از افزودن Trait به `User.php` کافی است دستور زیر را اجرا کنید تا نقش `super-admin` به کاربر اول اختصاص یابد:
> ```bash
> php artisan db:seed --class="Gamino\Panel\Modules\Users\Database\Seeders\UsersDatabaseSeeder"
> ```

---

## انتشار انتخابی فایل‌ها (`vendor:publish`)

هر بخشی از پکیج را که بخواهید سفارشی کنید، می‌توانید با تگ مربوطه Publish کنید:

| تگ | دستور | مسیر خروجی |
|---|---|---|
| `panel-config` | `php artisan vendor:publish --tag=panel-config` | `config/panel.php`, `media.php`, `locales.php` |
| `panel-assets` | `php artisan vendor:publish --tag=panel-assets --force` | `public/vendor/gamino-panel/` |
| `panel-migrations` | `php artisan vendor:publish --tag=panel-migrations` | `database/migrations/` |
| `panel-views` | `php artisan vendor:publish --tag=panel-views` | `resources/views/vendor/{module}/` |
| `panel-lang` | `php artisan vendor:publish --tag=panel-lang` | `lang/vendor/{module}/` |
| `panel-stubs` | `php artisan vendor:publish --tag=panel-stubs` | `stubs/gamino-panel/` |

---

## ساختار ماژول‌ها (داخلی و اختصاصی)

۶ ماژول پایه داخل خود پکیج قرار دارند و در `config/panel.php` قابل فعال یا غیرفعال کردن هستند:

- **Core**: لایه اصلی پنل (`core::layouts.admin` و `core::layouts.auth`)، سایدبار، تاپ‌بار، موتور `DataTable`، `TabNav`، `MenuRegistry`، `BreadcrumbManager`، کامپوننت‌های آماده UI/Form/Detail، سیستم اعتبارسنجی `@validateRequest`، رمزنگاری مقادیر (`ValueCodec`) و مستندات `/docs`.
- **Auth**: ورود، خروج و صفحه پروفایل کاربری.
- **Dashboard**: داشبورد مدیریتی.
- **Users**: مدیریت کامل کاربران، نقش‌ها و دسترسی‌ها بر پایه `spatie/laravel-permission`.
- **Media**: فایل منیجر کامل (آپلود امن، پوشه‌بندی درختی، حذف، کراپ، تغییر اندازه، لینک غیرمستقیم و زمان‌دار).
- **Menus**: مدیریت منوهای درختی فرانت‌اند و Drag & Drop.

### ساخت ماژول و CRUD جدید در پروژه میزبان

ماژول‌های اختصاصی پروژه شما داخل پوشه `Modules/` ساخته می‌شوند تا هسته پنل تمیز و قابل آپدیت بماند:

```bash
# ساخت ماژول جدید متصل به پنل (با ServiceProvider، منو، Routeها و ترجمه آماده)
php artisan panel:make-module Shop --icon=bi-bag

# ساخت CRUD کامل (Model, Migration, FormRequests, DataTable, Controller, Views, Translations, Routes + TabNav)
php artisan panel:make-crud Shop Product --tabs

# یا ساخت CRUD از روی جدول موجود در دیتابیس
php artisan panel:make-crud Shop Product --table=products --tabs
```

---

## ساخت یک صفحه جدید در پنل

برای ساخت هر صفحه جدید در پنل، کافی است از لایه `core::layouts.admin` ارث‌بری کنید و متن‌ها را از فایل ترجمه لاراول (`__('...')`) بخوانید:

```blade
@extends('core::layouts.admin')

@section('title', __('products::products.page_title'))
@section('page_id', 'productsPage')

@section('content')
  <x-core::ui.page-header
    :title="__('products::products.heading')"
    :subtitle="__('products::products.subtitle')"
  />

  <x-core::ui.card :title="__('products::products.create_title')" icon="bi-box-seam">
    <form method="POST" action="{{ route('products.store') }}">
      @csrf
      {{-- فیلدهای فرم --}}
    </form>
  </x-core::ui.card>
@endsection
```

---

## چندزبانه‌سازی استاندارد لاراول (RTL / LTR و انتخابگر پرچم‌دار)

تغییر زبان در پنل به‌صورت کامل و استاندارد لاراول انجام می‌شود و برای افزودن هر تعداد زبان جدید آماده است:

- **کانفیگ زبان‌ها:** `config/locales.php` (پیش‌فرض: `fa` فارسی و `en` انگلیسی، با زبان پیش‌فرض `fa`).
- **میدلویر `SetLocale`:** روی گروه `web` فعال است و `App::setLocale()` را از `session('locale')` تنظیم می‌کند.
- **منوی انتخاب زبان با پرچم:** کامپوننت `<x-core::ui.locale-switcher />` لیست زبان‌ها را به‌صورت داینامیک از `config/locales.php` همراه با پرچم SVG (`<x-core::ui.flag />`) نمایش می‌دهد.
- **مسیر تغییر زبان:** `GET /locale/{locale}` (نام Route: `core.locale.switch`).
- **جهت صفحه و استایل بوت‌استرپ:** تگ `<html lang="..." dir="...">` و فایل `bootstrap.rtl.min.css` / `bootstrap.min.css` خودکار بر اساس `dir` تعریف‌شده در `config/locales.php` رندر می‌شوند.

### جدول تنظیمات `config/locales.php`

| کلید | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `default` | `env('APP_LOCALE', 'fa')` | کد زبان پیش‌فرض پنل هنگام اولین ورود کاربر |
| `supported.{code}.name` | — | نام انگلیسی زبان (مثلاً `'Persian'`) |
| `supported.{code}.native` | — | نام بومی زبان برای نمایش در منوی انتخاب زبان (مثلاً `'فارسی'`) |
| `supported.{code}.code` | — | کد کوتاه نمایشی (مثلاً `'FA'` یا `'EN'`) |
| `supported.{code}.dir` | `'rtl'` یا `'ltr'` | جهت صفحه؛ فایل CSS بوت‌استرپ (`rtl` / `ltr`) و ویژگی `<html dir="...">` خودکار بر این اساس بارگذاری می‌شود |
| `supported.{code}.flag` | — | کد پرچم SVG برای `<x-core::ui.flag>` (پرچم‌های آماده: `ir`, `gb`, `us`, `sa`, `tr`, `de`, `fr`, `es`) |

### افزودن زبان جدید (مثلاً عربی یا ترکی)

کافی است یک ورودی جدید به `config/locales.php` اضافه کنید و فایل‌های ترجمه آن را در `Modules/{Module}/lang/{locale}/` قرار دهید:

```php
// config/locales.php
'ar' => [
    'name' => 'Arabic',
    'native' => 'العربية',
    'code' => 'AR',
    'dir' => 'rtl',
    'flag' => 'sa', // پرچم‌های آماده SVG: ir, gb, us, sa, tr, de, fr, es
],
```
