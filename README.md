# Gamino Panel (`gamino/panel`)

پکیج کامل پنل مدیریت ماژولار برای لاراول شامل `Core`، `Auth`، `Dashboard`، `Users`، `Media` و `Menus` همراه با موتور `DataTable`، `TabNav` (عمودی و افقی)، `ValueCodec`، `@validateRequest` و مولدهای ماژول و CRUD.

## نصب سریع

### ۱. افزودن مخزن محلی (برای تست محلی)

در `composer.json` پروژه لاراول:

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

### ۲. نصب پکیج و اتصال مدل `User`

```bash
composer require gamino/panel:@dev
```

پیش از اجرای دستور نصب، در `app/Models/User.php` Trait زیر را اضافه کنید:

```php
use Gamino\Panel\Support\Concerns\InteractsWithPanel;

class User extends Authenticatable
{
    use HasFactory, InteractsWithPanel, Notifiable;
}
```

### ۳. اجرای نصب پنل

```bash
php artisan panel:install
```

## انتشار انتخابی (`vendor:publish`)

- `php artisan vendor:publish --tag=panel-config`
- `php artisan vendor:publish --tag=panel-assets --force`
- `php artisan vendor:publish --tag=panel-migrations`
- `php artisan vendor:publish --tag=panel-views`
- `php artisan vendor:publish --tag=panel-lang`
- `php artisan vendor:publish --tag=panel-stubs`

## ساخت ماژول و CRUD جدید

```bash
php artisan panel:make-module Shop --icon=bi-bag
php artisan panel:make-crud Shop Product --tabs
```

مستندات کامل در پوشه `docs/` و همچنین در مسیر `/docs` داخل پنل در دسترس است.
