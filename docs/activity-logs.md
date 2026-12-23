# گزارش فعالیت‌ها (Activity Log / Audit Trail)

برای ردیابی تغییرات مدیران در پنل مدیریت (ایجاد، ویرایش و حذف رکوردها همراه با مقادیر قبل و بعد، کاربر انجام‌دهنده و آی‌پی)، سیستم **گزارش فعالیت‌ها** در هسته پکیج (`Core`) پیاده‌سازی شده است.

![چرخه ثبت خودکار گزارش فعالیت‌ها](/vendor/gamino-panel/docs/activity-log-lifecycle.svg)

---

## ۱. فعال‌سازی خودکار روی مدل‌ها (`LogsActivity`)

کافی است Trait `LogsActivity` را روی مدل Eloquent قرار دهید تا تمام عملیات `created`، `updated` و `deleted` به‌صورت خودکار ثبت شوند:

```php
<?php

namespace Modules\Pages\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Modules\Core\Traits\HasSeo;
use Gamino\Panel\Modules\Core\Traits\HasSlug;
use Gamino\Panel\Modules\Core\Traits\HasTranslations;
use Gamino\Panel\Modules\Core\Traits\LogsActivity;
use Gamino\Panel\Modules\Core\Traits\Publishable;

class Page extends BaseModel
{
    use HasSeo;
    use HasSlug;
    use HasTranslations;
    use LogsActivity;
    use Publishable;
}
```

### نمونه خروجی JSON ذخیره‌شده در ستون `properties` هنگام ویرایش (`updated`)

```json
{
  "old": {
    "status": "draft",
    "title": "{\"fa\":\"درباره ما\"}"
  },
  "new": {
    "status": "published",
    "title": "{\"fa\":\"درباره شرکت گامی نو\"}"
  }
}
```

> **نکته امنیتی:** فیلدهای حساس مثل `password` و `remember_token` و همچنین `created_at` و `updated_at` به‌صورت خودکار از خروجی لاگ فیلتر می‌شوند.

---

## ۲. ثبت دستی رویدادهای سفارشی در کنترلر یا سرویس

وقتی می‌خواهید عملیاتی غیر از CRUD استاندارد (مثل تایید دیدگاه، تغییر وضعیت رزومه یا ارسال پیش‌فاکتور) را با توضیحات دقیق ثبت کنید:

```php
use Gamino\Panel\Modules\Core\Models\ActivityLog;

public function approve(PostComment $comment): RedirectResponse
{
    $previous = $comment->status;
    $comment->update(['status' => 'approved']);

    ActivityLog::record(
        action: 'updated',
        subject: $comment,
        label: 'تایید دیدگاه کاربر '.$comment->author_name,
        properties: [
            'old_status' => $previous,
            'new_status' => 'approved',
            'post_id' => $comment->post_id,
        ],
    );

    return back()->with('success', 'دیدگاه تایید شد.');
}
```

---

## ۳. کوئری گرفتن از لاگ‌ها در کد

```php
use Gamino\Panel\Modules\Core\Models\ActivityLog;
use Modules\Pages\Models\Page;

// آخرین ۱۰ فعالیت مربوط به یک صفحه خاص
$pageLogs = ActivityLog::query()
    ->with('user')
    ->where('subject_type', Page::class)
    ->where('subject_id', $page->id)
    ->latest('id')
    ->limit(10)
    ->get();

// آخرین فعالیت‌های یک مدیر مشخص
$adminLogs = ActivityLog::query()
    ->where('user_id', $user->id)
    ->latest('id')
    ->paginate(20);
```

---

## ۴. مسیرها و سطوح دسترسی

صفحه گزارش فعالیت‌ها زیر منوی **تنظیمات ← گزارش فعالیت‌ها** قرار دارد:
- لیست و فیلتر (عملیات، عنوان رکورد، آی‌پی، تاریخ): `route('core.activity-logs.index')`
- جزئیات کامل تغییرات (JSON): `route('core.activity-logs.show', $log)`

| مجوز | توضیح |
|---|---|
| `activity_logs.view` | مشاهده لیست و صفحه جزئیات گزارش فعالیت‌ها |
| `activity_logs.delete` | حذف تکی و گروهی گزارش‌ها |
