# Gamino Panel (`gamino/panel`)

پکیج پنل مدیریت ماژولار برای لاراول شامل `Core`، `Auth`، `Dashboard`، `Users`، `Media` و `Menus` همراه با `DataTable`، `TabNav` (عمودی و افقی)، `ValueCodec`، `@validateRequest` و مولدهای ماژول و CRUD.

## نصب گام‌به‌گام در پروژه لاراول جدید

### ۱. تنظیم `.env` و دیتابیس
```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_DATABASE=my_panel
DB_USERNAME=root
DB_PASSWORD=
```

### ۲. نصب پکیج با Composer
در `composer.json` پروژه میزبان اضافه کنید:
```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/joveini224/Gamin-Panel-Package.git"
    }
]
```
سپس اجرا کنید:
```bash
composer require gamino/panel:^1.0
```

### ۳. افزودن Trait به `app/Models/User.php` *(قبل از `panel:install`)*
```php
use Gamino\Panel\Support\Concerns\InteractsWithPanel;

class User extends Authenticatable
{
    use HasFactory, InteractsWithPanel, Notifiable;
}
```

### ۴. تنظیم ریدایرکت در `bootstrap/app.php`
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->redirectGuestsTo(fn () => route('login'));
    $middleware->redirectUsersTo(fn () => route('dashboard.index'));
})
```

### ۵. نصب پنل و ساخت مدیر کل
```bash
php artisan panel:install
php artisan panel:make-admin
php artisan serve
```

ورود به پنل: `http://127.0.0.1:8000/admin/login` | مستندات داخلی: `http://127.0.0.1:8000/docs`

## انتشار انتخابی (`vendor:publish`)
- `php artisan vendor:publish --tag=panel-config`
- `php artisan vendor:publish --tag=panel-assets --force`
- `php artisan vendor:publish --tag=panel-migrations`
- `php artisan vendor:publish --tag=panel-views`
- `php artisan vendor:publish --tag=panel-lang`
- `php artisan vendor:publish --tag=panel-stubs`

## ساخت ماژول و CRUD جدید
```bash
# ۱. ساخت ماژول و معرفی به Autoloader کامپوزر
php artisan panel:make-module Shop --icon=bi-bag
composer dump-autoload

# ۲. ساخت CRUD (حالت جدول جدید با Migration)
php artisan panel:make-crud Shop Product --tabs
php artisan migrate

# یا ساخت CRUD از روی جدول موجود در دیتابیس (بدون Migration)
php artisan panel:make-crud Shop Product --table=products --tabs
```
