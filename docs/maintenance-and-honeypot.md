# حالت تعمیرات و محافظت ضداسپم (Honeypot)

برای مدیریت ایمن سایت در زمان بروزرسانی و جلوگیری از ارسال هرزنامه (Spam) روی فرم‌های عمومی، دو میان‌افزار آماده در پکیج تعبیه شده است.

---

## ۱. حالت تعمیرات (`CheckMaintenanceMode`)

این میان‌افزار به‌صورت خودکار روی گروه `web` ثبت شده است و مقدار تنظیم `system.maintenance_mode` را از **تنظیمات عمومی ← سیستم و قالب** می‌خواند.

### رفتار سیستم هنگام فعال بودن حالت تعمیرات
- **بازدیدکنندگان مهمان:** صفحه اختصاصی تعمیرات (`core::errors.maintenance`) با کد وضعیت `503` و پیام دلخواه `system.maintenance_message` را می‌بینند.
- **مسیرهای مستثنا (همیشه در دسترس):**
  - کاربران واردشده (`auth()->check()`) و مدیران پنل
  - تمام مسیرهای پنل مدیریت (`/{prefix}/*`)
  - مسیرهای `/login`، `/logout`، `/locale/*`، `/up`، `/sitemap.xml` و `/robots.txt`

### مثال: فعال/غیرفعال کردن حالت تعمیرات به‌صورت برنامه‌نویسی

```php
use Gamino\Panel\Modules\Settings\Services\SettingsService;

$settings = app(SettingsService::class);

// فعال‌سازی حالت تعمیرات همراه با پیام فارسی و انگلیسی
$settings->set('system', 'maintenance_mode', true, 'switch', false);
$settings->set('system', 'maintenance_message', [
    'fa' => 'در حال ارتقای سرور هستیم؛ تا ساعت ۱۲ برمی‌گردیم.',
    'en' => 'Scheduled upgrade in progress. We will be back shortly.',
], 'textarea', true);

// غیرفعال‌سازی
$settings->set('system', 'maintenance_mode', false, 'switch', false);
```

---

## ۲. محافظت ضداسپم فرم‌ها (`ProtectWithHoneypot`)

میان‌افزار با نام مستعار `honeypot` در پکیج ثبت شده و در کنار `throttle` لاراول، فرم‌های عمومی (تماس با ما، درخواست مشاوره، ارسال رزومه، خبرنامه و دیدگاه) را در برابر ربات‌ها ایمن می‌کند.

### مثال واقعی ۱ — فرم تماس با ما در Blade

```blade
<form action="{{ route('site.contact.store') }}" method="POST">
    @csrf
    <x-core::form.honeypot />

    <div class="mb-3">
        <label class="form-label">نام و نام خانوادگی</label>
        <input type="text" name="name" class="form-control" required />
    </div>

    <div class="mb-3">
        <label class="form-label">پیام شما</label>
        <textarea name="message" class="form-control" rows="4" required></textarea>
    </div>

    <button type="submit" class="btn btn-primary">ارسال پیام</button>
</form>
```

### مثال واقعی ۲ — ثبت روت‌ها با `honeypot` و محدودیت نرخ (`throttle`)

```php
// حداکثر ۱۰ ارسال در هر ۱ دقیقه به ازای هر IP + فیلتر ضداسپم Honeypot
Route::post('/contact', [SiteController::class, 'contactStore'])
    ->middleware(['honeypot', 'throttle:10,1'])
    ->name('site.contact.store');

Route::post('/leads', [LeadPublicController::class, 'store'])
    ->middleware(['honeypot', 'throttle:6,1'])
    ->name('site.leads.store');

Route::post('/newsletter/subscribe', [NewsletterPublicController::class, 'store'])
    ->middleware(['honeypot', 'throttle:10,1'])
    ->name('site.newsletter.subscribe');
```

### مثال واقعی ۳ — رفتار با درخواست‌های AJAX / JSON
اگر یک ربات فیلد مخفی `_hp_website` را در درخواست `Accept: application/json` پر کند، میان‌افزار قبل از رسیدن به کنترلر این پاسخ را برمی‌گرداند:

```json
// HTTP 422 Unprocessable Content
{
  "message": "Spam detected."
}
```
