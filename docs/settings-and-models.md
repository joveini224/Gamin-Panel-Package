# تنظیمات قابل توسعه (`Settings`) و Traitهای پایه مدل‌ها

پکیج **`gamino/panel`** شامل یک موتور تنظیمات کش‌شده و قابل توسعه (`SettingsRegistry`) و مجموعه‌ای از Traitهای آماده برای ساخت سریع مدل‌های چندزبانه، دارای اسلاگ، قابل انتشار و قابل مرتب‌سازی است.

---

## ۱. سیستم تنظیمات عمومی (`Settings`)

### خواندن تنظیمات در PHP و Blade

```php
use Gamino\Panel\Modules\Settings\Facades\Settings;

// خواندن مقدار با مقدار پیش‌فرض
$siteName = Settings::get('general.site_name', 'گامی نو');
$phone = Settings::get('contact.phone');

// خواندن مقدار برای یک زبان مشخص (در فیلدهای چندزبانه)
$enName = Settings::get('general.site_name', 'Gamino', 'en');

// ذخیره یا بروزرسانی برنامه‌نویسی
Settings::set('system', 'multilingual', true, 'switch', false);
```

### مثال واقعی: افزودن یک تب تنظیمات اختصاصی از ماژول بیزینسی

هر ماژول می‌تواند در `ServiceProvider::boot()` تب جدیدی به صفحه **تنظیمات عمومی** اضافه کند (بدون دستکاری پکیج):

```php
use Gamino\Panel\Modules\Settings\Support\SettingField;
use Gamino\Panel\Modules\Settings\Support\SettingsRegistry;
use Gamino\Panel\Modules\Settings\Support\SettingTab;

if ($this->app->bound(SettingsRegistry::class)) {
    $this->app->make(SettingsRegistry::class)->registerTab(
        SettingTab::make('careers', 'تنظیمات استخدام')
            ->icon('bi-person-workspace')
            ->description('ایمیل منابع انسانی و محدودیت آپلود رزومه')
            ->order(60)
            ->fields([
                SettingField::make('hr_email', 'ایمیل دریافت رزومه')
                    ->type('email')
                    ->ltr()
                    ->col('col-md-6'),
                SettingField::make('allow_open_applications', 'دریافت رزومه عمومی فعال باشد')
                    ->type('switch')
                    ->default(true)
                    ->col('col-md-6'),
                SettingField::make('welcome_text', 'متن بالای صفحه فرصت‌های شغلی')
                    ->type('textarea')
                    ->rows(3)
                    ->translatable(),
            ])
    );
}
```

> پس از ثبت، مقادیر با `Settings::get('careers.hr_email')` و `Settings::get('careers.welcome_text')` به‌صورت کش‌شده در کل پروژه در دسترس هستند.

---

## ۲. Traitهای پایه مدل‌ها (`Core\Traits`)

### مثال واقعی کامل یک مدل استاندارد (`Service`)

```php
<?php

namespace Modules\Services\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Modules\Core\Traits\HasSeo;
use Gamino\Panel\Modules\Core\Traits\HasSlug;
use Gamino\Panel\Modules\Core\Traits\HasTranslations;
use Gamino\Panel\Modules\Core\Traits\LogsActivity;
use Gamino\Panel\Modules\Core\Traits\Publishable;
use Gamino\Panel\Modules\Core\Traits\Sortable;

class Service extends BaseModel
{
    use HasSeo;
    use HasSlug;
    use HasTranslations;
    use LogsActivity;
    use Publishable;
    use Sortable;

    /** ستون‌های JSON چندزبانه */
    protected array $translatable = ['title', 'summary', 'content'];
}
```

### ۱) چندزبانه‌سازی (`HasTranslations`)
ستون‌ها در دیتابیس از نوع `json` هستند و به‌صورت خودکار زبان فعلی (`app()->getLocale()`) را با fallback برمی‌گردانند:

```php
// ذخیره چندزبانه
$service = Service::query()->create([
    'title' => ['fa' => 'طراحی وب‌سایت', 'en' => 'Web Development'],
]);

// خواندن خودکار بر اساس زبان فعلی اپلیکیشن
echo $service->title; // در فارسی: "طراحی وب‌سایت"

// خواندن ترجمه یک زبان مشخص
echo $service->trans('title', 'en'); // "Web Development"

// خواندن بدون fallback (مناسب مقداردهی فیلدهای فرم ویرایش)
$faOnly = $service->getTranslation('title', 'fa', false);
```

### ۲) اسلاگ یکتا (`HasSlug`)
به‌صورت خودکار از روی `title` (با پشتیبانی از حروف فارسی و انگلیسی) `slug` می‌سازد و در صورت تکراری بودن عدد `-2`, `-3` اضافه می‌کند:

```php
$service = Service::query()->published()->whereSlug($slug)->firstOrFail();
```

### ۳) وضعیت انتشار (`Publishable` + `PublishStatus`)
```php
use Gamino\Panel\Modules\Core\Enums\PublishStatus;

// فقط رکوردهای منتشرشده (status = published و published_at <= now)
$published = Service::query()->published()->ordered()->get();

// بررسی روی یک مدل
if ($service->isPublished()) { ... }

// گزینه‌ها و رنگ‌ها برای فرم و DataTable
$options = PublishStatus::options(); // ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', ...]
$colors  = PublishStatus::colors();  // ['draft' => 'secondary', 'published' => 'success', ...]
```

### ۴) مرتب‌سازی (`Sortable`)
به‌صورت خودکار مقدار `sort_order` بعدی را هنگام ایجاد ست می‌کند و متدهای زیر را دارد:

```php
// دریافت مرتب‌شده بر اساس sort_order و id
$items = Service::query()->ordered()->get();

// تغییر ترتیب گروهی (مناسب Drag & Drop)
Service::reorderByIds([$thirdId, $firstId, $secondId]);
```

### ۵) تبدیل تاریخ شمسی / میلادی (`JalaliDate`)
```php
use Gamino\Panel\Modules\Core\Support\JalaliDate;

// تبدیل تاریخ شمسی به Carbon
$carbon = JalaliDate::parseToCarbon('1405/09/29 14:30'); // 2026-12-20 14:30

// فرمت‌دهی Carbon به تاریخ شمسی
echo JalaliDate::format(now(), withTime: true); // 1405/10/02 09:00
```
