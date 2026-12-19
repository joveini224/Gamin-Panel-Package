# انتشار فایل‌ها (`vendor:publish`) و دستورات Artisan

پکیج **`gamino/panel`** به شکلی طراحی شده که در حالت پیش‌فرض تمام فایل‌هایش (ویوها، ترجمه‌ها، مایگریشن‌ها و Stubها) مستقیماً از داخل `vendor/gamino/panel` بارگذاری شوند تا با هر `composer update` به‌راحتی به‌روزرسانی شوند. هر زمان بخواهید بخشی را در پروژه خود سفارشی کنید، فقط همان بخش را Publish می‌کنید.

---

## ۱. جدول کامل دستورات `vendor:publish`

| تگ | دستور Artisan | مسیر مقصد در پروژه | کاربرد و توضیح |
|---|---|---|---|
| `panel-config` | `php artisan vendor:publish --tag=panel-config` | `config/panel.php`<br>`config/media.php`<br>`config/locales.php` | تنظیم پیشوند آدرس، مدل `User`، روشن/خاموش کردن ماژول‌های داخلی، تم، تب‌باکس و مدیا |
| `panel-assets` | `php artisan vendor:publish --tag=panel-assets --force` | `public/vendor/gamino-panel/` | انتشار فایل‌های CSS و JS آماده پنل (توصیه می‌شود پس از هر آپدیت پکیج با `--force` اجرا شود) |
| `panel-migrations` | `php artisan vendor:publish --tag=panel-migrations` | `database/migrations/` | انتشار مایگریشن‌های ماژول‌های داخلی (`media`, `menus`) برای ویرایش یا افزودن ستون‌های سفارشی |
| `panel-views` | `php artisan vendor:publish --tag=panel-views` | `resources/views/vendor/{module}/` | سفارشی‌سازی صفحات Blade (لایه `admin`، فرم لاگین، داشبورد، کاربران، مدیا و منوها) |
| `panel-lang` | `php artisan vendor:publish --tag=panel-lang` | `lang/vendor/{module}/` | ویرایش متن‌ها و ترجمه‌های فارسی/انگلیسی یا افزودن زبان جدید |
| `panel-stubs` | `php artisan vendor:publish --tag=panel-stubs` | `stubs/gamino-panel/` | سفارشی‌سازی قالب فایل‌هایی که با `panel:make-module` و `panel:make-crud` ساخته می‌شوند |

> **نکته:** اگر فقط یک ویوی خاص (مثلاً صفحه ورود) را می‌خواهید تغییر دهید، بعد از Publish کردن `panel-views` می‌توانید بقیه فایل‌های `resources/views/vendor/` را حذف کنید تا سایر صفحات همچنان خودکار از نسخه جدید پکیج به‌روزرسانی شوند.

---

## ۲. راهنمای به‌روزرسانی پکیج (Update Workflow)

برای دریافت نسخه‌های جدید پکیج در پروژه‌های میزبان:

```bash
composer update gamino/panel
php artisan vendor:publish --tag=panel-assets --force
php artisan migrate
php artisan optimize:clear
```

> برای خودکارسازی انتشار Assets پس از هر `composer update`، می‌توانید دستور زیر را در بخش `scripts.post-update-cmd` فایل `composer.json` پروژه میزبان اضافه کنید:
> ```json
> "@php artisan vendor:publish --tag=panel-assets --ansi --force"
> ```

---

## ۳. مرجع کامل `config/panel.php`

```php
return [
    // پیشوند آدرس پنل (برای نصب روی ریشه خالی بگذارید: '')
    'prefix' => env('GAMINO_PANEL_PREFIX', 'admin'),

    // میدلویرهای پایه مسیرهای پنل
    'middleware' => ['web'],

    // مدل کاربر پروژه میزبان
    'user_model' => env('GAMINO_PANEL_USER_MODEL', App\Models\User::class),

    // فعال یا غیرفعال کردن ماژول‌های داخلی پکیج (Core همیشه فعال است)
    'modules' => [
        'auth' => true,
        'dashboard' => true,
        'users' => true,
        'media' => true,
        'menus' => true,
    ],

    // انکد شناسه‌ها و مقادیر حساس
    'encoding' => [
        'enabled' => (bool) env('CORE_ENCODE_IDS', false),
        'key' => env('CORE_ENCODE_KEY'),
        'prefix' => (string) env('CORE_ENCODE_PREFIX', ''),
        'strict' => true,
    ],

    // تم و رنگ اصلی پنل
    'theme' => [
        'default_mode' => env('CORE_THEME_MODE', 'light'),
        'default_accent' => env('CORE_THEME_ACCENT', 'indigo'),
        'allow_user_accent_switch' => false,
    ],

    // تنظیمات پیش‌فرض تب‌باکس (عمودی / افقی)
    'tabs' => [
        'default_orientation' => env('CORE_TABS_ORIENTATION', 'vertical'),
        'sticky' => (bool) env('CORE_TABS_STICKY', true),
        'sidebar_cols' => 'col-12 col-lg-3',
        'content_cols' => 'col-12 col-lg-9',
    ],

    // نمایش یا مخفی‌سازی صفحه مستندات داخلی (/docs)
    'docs' => [
        'enabled' => true,
    ],
];
```

---

## ۴. دستورات Artisan پکیج

### الف) نصب و راه‌اندازی (`panel:install`)

```bash
php artisan panel:install
```

| آپشن | کاربرد |
|---|---|
| `--force` | بازنویسی فایل‌های کانفیگ منتشرشده |
| `--skip-migrate` | عدم اجرای خودکار `migrate` |
| `--skip-seed` | عدم اجرای Seeder نقش‌ها و دسترسی‌های پیش‌فرض |
| `--no-admin` | رد کردن پرسش ساخت کاربر `super-admin` اولیه |

### ب) ساخت کاربر مدیر (`panel:make-admin`)

هر زمان (چه بعد از نصب و چه وقتی از قبل کاربری در دیتابیس وجود دارد) می‌توانید با این دستور یک کاربر `super-admin` بسازید یا نقش `super-admin` را به ایمیل موجود بدهید:

```bash
php artisan panel:make-admin

# یا به‌صورت غیرتعاملی با آپشن‌ها
php artisan panel:make-admin --name="Super Admin" --email="admin@example.com" --password="password123"
```

### پ) ساخت ماژول جدید (`panel:make-module`)

این دستور یک ماژول استاندارد در مسیر `Modules/{Name}` پروژه میزبان می‌سازد که از ابتدا به منوساز سایدبار، پیشوند آدرس پنل و ترجمه فارسی/انگلیسی متصل است:

```bash
php artisan panel:make-module Shop --icon=bi-bag
composer dump-autoload
```

> **پیش‌نیاز پروژه جدید:** برای اینکه Composer کلاس‌های پوشه `Modules/` را بشناسد، باید `wikimedia/composer-merge-plugin` با مسیر `Modules/*/composer.json` در `composer.json` پروژه میزبان تنظیم شده باشد و پس از ساخت هر ماژول جدید، `composer dump-autoload` اجرا شود.

فایل‌ها و پوشه‌های آماده‌شده:
- `Modules/Shop/app/Providers/ShopServiceProvider.php` (متصل به `MenuRegistry`)
- `Modules/Shop/routes/web.php` (متصل به `Panel::middleware()` و `Panel::prefix()`)
- `Modules/Shop/lang/fa/common.php` و `lang/en/common.php`
- پوشه‌های `app/DataTables`، `app/Support` و `app/Http/Requests`

### ت) ساخت CRUD کامل (`panel:make-crud`)

الگوی دستور: `php artisan panel:make-crud {Module} {Entity}`
- **`{Module}`**: نام ماژول (مثلاً `Shop`) — هر ماژول می‌تواند چندین CRUD داشته باشد (مثل `Product`، `Category`، `Order`).
- **`{Entity}`**: نام مدل/موجودیت به‌صورت مفرد (مثلاً `Product`).

بسته به اینکه جدول دیتابیس از قبل ساخته شده یا نه، **یکی** از دو حالت زیر را اجرا کنید:

```bash
# حالت ۱: جدول هنوز وجود ندارد (فایل Migration + CRUD کامل با فیلدهای پیش‌فرض می‌سازد)
php artisan panel:make-crud Shop Product --icon=bi-box-seam --tabs

# حالت ۲: جدول از قبل در دیتابیس هست (ستون‌ها را از جدول products می‌خواند و Migration نمی‌سازد)
php artisan panel:make-crud Shop Product --table=products --tabs

# بازنویسی فایل‌های موجود در صورت نیاز
php artisan panel:make-crud Shop Product --force
```

| آرگومان / آپشن | کاربرد |
|---|---|
| `{Module}` | نام ماژول مقصد (در صورت نبودن، به‌صورت خودکار ساخته می‌شود) |
| `{Entity}` | نام مفرد مدل/موجودیت داخل ماژول (مثلاً `Product` یا `Post`) |
| `--table=` | خواندن خودکار ستون‌ها و نوع داده‌ها از جدول موجود در دیتابیس (بدون ساخت Migration) |
| `--icon=` | کلاس آیکون Bootstrap (`bi-*`) برای منو و هدر تب‌ها |
| `--tabs` | تولید خودکار کلاس `Modules/{Module}/app/Support/{Entity}Tabs.php` برای تب‌بندی صفحات |
| `--force` | بازنویسی فایل‌هایی که قبلاً ساخته شده‌اند |
