# نصب و راه‌اندازی سریع در پروژه لاراول جدید

این راهنمای گام‌به‌گام برای بالا آوردن کامل **Gamino Panel** (`gamino/panel`) روی یک پروژه خام لاراول از صفر تا ورود به داشبورد است.

---

## گام ۱: ساخت پروژه لاراول و تنظیم `.env`

یک پروژه جدید لاراول بسازید و دیتابیس آن را در MySQL ایجاد کنید:

```bash
composer create-project laravel/laravel my-panel
cd my-panel
```

فایل `.env` را باز کرده و `APP_URL` و اطلاعات دیتابیس را تنظیم کنید *(مقدار `APP_URL` باید بدون فاصله و بدون `_` باشد)*:

```dotenv
APP_NAME="Gamino Panel"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=my_panel
DB_USERNAME=root
DB_PASSWORD=

# تنظیمات اختیاری پنل
GAMINO_PANEL_PREFIX=admin
CORE_THEME_MODE=light
CORE_THEME_ACCENT=indigo
CORE_TABS_ORIENTATION=vertical
CORE_TABS_STICKY=true
```

---

## گام ۲: تنظیم `composer.json` و نصب پکیج

در فایل `composer.json` پروژه جدید، دو بخش زیر را اضافه/بررسی کنید:
1. **`repositories`** برای دریافت پکیج از گیت‌هاب
2. **`merge-plugin`** و **`allow-plugins`** تا ماژول‌هایی که بعداً در پوشه `Modules/` می‌سازید به‌صورت خودکار Autoload شوند:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/joveini224/Gamin-Panel-Package.git"
    }
],
"extra": {
    "laravel": {
        "dont-discover": []
    },
    "merge-plugin": {
        "include": [
            "Modules/*/composer.json"
        ]
    }
},
"config": {
    "allow-plugins": {
        "wikimedia/composer-merge-plugin": true
    }
}
```

سپس پکیج را نصب کنید:

```bash
composer require gamino/panel:^1.0
```

> **اگر خطای محدودیت GitHub API (`60 calls/hr`) یا خطای `hiddeninput.exe` در ویندوز گرفتید:**
> یک [توکن فقط‌خواندنی گیت‌هاب](https://github.com/settings/personal-access-tokens/new?name=Composer) بسازید و قبل از `composer require` این دستور را بزنید:
> ```bash
> composer config -g github-oauth.github.com YOUR_GITHUB_TOKEN
> ```
> **نصب محلی (`path`):** برای تست لوکال، `"type": "path"` و `"url": "D:/laragon/www/Gamino-Panel/packages/gamino/panel"` بگذارید و `composer require gamino/panel:@dev` بزنید.
> **نصب از Packagist:** پس از ثبت در Packagist نیازی به `repositories` نیست و فقط `composer require gamino/panel` کافی است.

---

## گام ۳: اتصال مدل `User` به پنل *(قبل از اجرای نصب)*

فایل `app/Models/User.php` را باز کرده و Trait `InteractsWithPanel` را اضافه کنید:

```php
<?php

namespace App\Models;

use Gamino\Panel\Support\Concerns\InteractsWithPanel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, InteractsWithPanel, Notifiable;
}
```

---

## گام ۴: تنظیم مسیر ریدایرکت در `bootstrap/app.php`

در فایل `bootstrap/app.php` بخش `withMiddleware` را به شکل زیر تنظیم کنید:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->redirectGuestsTo(fn () => route('login'));
    $middleware->redirectUsersTo(fn () => route('dashboard.index'));
})
```

---

## گام ۵: اجرای دستور نصب پنل

```bash
php artisan panel:install
```

این دستور به‌صورت خودکار موارد زیر را انجام می‌دهد:
1. انتشار کانفیگ و مایگریشن‌های `spatie/laravel-permission` و `nwidart/laravel-modules`
2. انتشار فایل‌های تنظیمات (`config/panel.php`، `config/media.php`، `config/locales.php`)
3. انتشار فایل‌های CSS/JS پنل به `public/vendor/gamino-panel/`
4. ساخت `public/storage` (`storage:link`)
5. اجرای `php artisan migrate`
6. ساخت نقش‌ها و دسترسی‌های پیش‌فرض (`super-admin`، `admin`، `user`)

---

## گام ۶: ساخت کاربر مدیر (`super-admin`)

اگر در مرحله قبل کاربر مدیر نساختید (یا هر زمان خواستید مدیر جدید بسازید)، دستور زیر را اجرا کنید:

```bash
php artisan panel:make-admin
```

یا به‌صورت یک‌خطی بدون سوال تعاملی:

```bash
php artisan panel:make-admin --name="Super Admin" --email="admin@example.com" --password="password123"
```

---

## گام ۷: اجرا و ورود به پنل

```bash
php artisan serve
```

حالا مرورگر را باز کرده و وارد آدرس زیر شوید:
- **ورود به پنل:** `http://127.0.0.1:8000/admin/login`
- **مستندات داخلی:** `http://127.0.0.1:8000/docs`

### مثال عملی از صفر تا صد: ساخت ماژول `Content` با CRUD «مقالات (`Post`)»

فرض کنید می‌خواهید یک بخش **مدیریت محتوا (`Content`)** با زیربخش **مقالات (`Post`)** در پنل بسازید. دقیقاً همین ۴ دستور را به ترتیب اجرا کنید:

```bash
# ۱. ساخت ماژول Content با آیکون سایدبار
php artisan panel:make-module Content --icon=bi-file-earmark-text

# ۲. معرفی ماژول جدید به Autoloader کامپوزر (الزامی بعد از ساخت هر ماژول جدید)
composer dump-autoload

# ۳. ساخت CRUD کامل برای مدل Post داخل ماژول Content همراه با تب‌باکس
php artisan panel:make-crud Content Post --tabs

# ۴. اجرای Migration جدول posts که در مرحله ۳ ساخته شد
php artisan migrate
```

حالا در فایل `Modules/Content/app/Providers/ContentServiceProvider.php` لینک منوی «مقالات» را به سایدبار وصل کنید (کپی-پیست آماده):

```php
protected function registerPanelNavigation(): void
{
    $this->app->make(MenuRegistry::class)->add(
        MenuItem::make('content', 'content::common.menu_title')
            ->icon('bi-file-earmark-text')
            ->active(['posts.*'])
            ->order(40)
            ->children([
                MenuItem::make('posts_list', 'content::posts.page_title')
                    ->icon('bi-journal-text')
                    ->route('posts.index')
                    ->active('posts.*')
                    ->order(10),
            ])
    );
}
```

اکنون صفحه پنل (`http://127.0.0.1:8000/admin`) را رفرش کنید — منوی **Content ← مقالات** همراه با جدول `DataTable`، فرم ایجاد/ویرایش، اعتبارسنجی خودکار `@validateRequest` و صفحه جزئیات آماده استفاده است!

> **نکته مهم:** اگر جدول `posts` را از قبل در دیتابیس ساخته‌اید، در مرحله ۳ به جای دستور بالا از `--table=posts` استفاده کنید (تا ستون‌ها را مستقیم از دیتابیس بخواند و Migration جدید نسازد):
> ```bash
> php artisan panel:make-crud Content Post --table=posts --tabs
> ```

---

## چک‌لیست عیب‌یابی سریع

| مشکل | راه‌حل |
|---|---|
| خطای `Class "Modules\...\Providers\...ServiceProvider" not found` بعد از `panel:make-module` | تنظیم `merge-plugin` را مطابق بخش بالا در `composer.json` اضافه کنید و سپس `composer dump-autoload` بزنید. |
| خطای `Invalid URI: Host is malformed` هنگام نصب | مقدار `APP_URL` در `.env` را بررسی کنید (مثل `http://127.0.0.1:8000` بدون فاصله و بدون `_`). |
| منوهای کاربران، مدیا و منوها در سایدبار دیده نمی‌شوند | مطمئن شوید `InteractsWithPanel` در `User.php` است و سپس `php artisan panel:make-admin` یا `php artisan db:seed --class="Gamino\Panel\Modules\Users\Database\Seeders\UsersDatabaseSeeder"` بزنید. |
| خطای `GitHub API limit (60 calls/hr)` یا کرش `hiddeninput.exe` در ویندوز هنگام `composer require` | یک GitHub Personal Access Token بسازید و مستقیماً با دستور `composer config -g github-oauth.github.com YOUR_TOKEN` ذخیره کنید تا از ورودی مخفی ویندوز عبور کند. |
| آپدیت نشدن ظاهر یا فایل‌های JS پس از `composer update` | دستور `php artisan vendor:publish --tag=panel-assets --force` و `php artisan view:clear` را اجرا کنید. |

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

ماژول‌های اختصاصی پروژه شما داخل پوشه `Modules/` ساخته می‌شوند تا هسته پنل تمیز و قابل آپدیت بماند.

#### ۱) ساخت ماژول جدید (`panel:make-module`)

```bash
php artisan panel:make-module Shop --icon=bi-bag
composer dump-autoload
```

این دستور پوشه `Modules/Shop` را همراه با `ShopServiceProvider` (متصل به منوی سایدبار)، `routes/web.php` و فایل‌های ترجمه `fa`/`en` می‌سازد.

#### ۲) ساخت CRUD داخل ماژول (`panel:make-crud`)

الگوی کلی دستور:

```bash
php artisan panel:make-crud {Module} {Entity} [--table=...] [--icon=...] [--tabs] [--force]
```

- **`{Module}`** (مثل `Shop` یا `Content`): نام **ماژول** است. یک ماژول می‌تواند چندین CRUD مختلف داشته باشد (مثلاً داخل `Shop` هم `Product`، هم `Category` و هم `Order`). اگر ماژول وجود نداشته باشد، خودش اول آن را می‌سازد.
- **`{Entity}`** (مثل `Product` یا `Post`): نام **مدل / موجودیت** به‌صورت **مفرد** است.
- **`--tabs`** *(اختیاری)*: کلاس `TabNav` (مثل `ProductTabs`) را برای تب‌بندی صفحات نمایش و ویرایش می‌سازد.
- **`--icon=`** *(اختیاری)*: آیکون Bootstrap (`bi-*`) برای منو و هدر صفحات.
- **`--force`** *(اختیاری)*: بازنویسی فایل‌هایی که قبلاً ساخته شده‌اند.

این دستور **دو حالت اجرا** دارد و بسته به وضعیت دیتابیس، فقط **یکی** از آن‌ها را اجرا می‌کنید:

- **حالت الف — وقتی جدول هنوز در دیتابیس وجود ندارد (بدون `--table`):**
  فایل **Migration** جدید می‌سازد و CRUD کامل (Model، FormRequests، DataTable، Controller، Viewها، ترجمه‌ها و Routeها) را با فیلدهای پیش‌فرض تولید می‌کند:
  ```bash
  php artisan panel:make-crud Shop Product --tabs
  php artisan migrate
  ```

- **حالت ب — وقتی جدول از قبل در دیتابیس وجود دارد (با `--table=نام_جدول`):**
  ستون‌های جدول موجود در دیتابیس را به‌صورت خودکار می‌خواند و `$fillable`، قوانین Validation، ستون‌های DataTable و فیلدهای فرم را دقیقاً بر اساس همان جدول می‌سازد *(و دیگر Migration جدید تولید نمی‌کند)*:
  ```bash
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
