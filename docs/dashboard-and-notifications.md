# داشبورد قابل توسعه و سیستم اعلان‌ها

پکیج **`gamino/panel`** امکان ثبت کارت‌های آماری (KPI)، ویجت‌های سفارشی در صفحه داشبورد و ارسال اعلان‌های داخلی پنل (همراه با ایمیل هشدار) را برای تمام ماژول‌های پروژه فراهم می‌کند.

![معماری داشبورد قابل توسعه و سیستم اعلان‌ها](/vendor/gamino-panel/docs/dashboard-notifications-flow.svg)

---

## ۱. داشبورد قابل توسعه (`DashboardRegistry`)

به‌جای ویرایش مستقیم ویوی داشبورد پکیج، هر ماژول در متد `boot()` سرویس‌پروایدر خود، کارت‌های آماری (`DashboardStat`) یا ویجت‌های سفارشی (`DashboardWidget`) را ثبت می‌کند.

### مثال واقعی: ثبت کارت‌های KPI در سرویس‌پروایدر یک ماژول

```php
<?php

namespace Modules\Leads\Providers;

use Gamino\Panel\Modules\Dashboard\Support\DashboardRegistry;
use Gamino\Panel\Modules\Dashboard\Support\DashboardStat;
use Modules\Leads\Models\LeadRequest;
use Nwidart\Modules\Support\ModuleServiceProvider;

class LeadsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($this->app->bound(DashboardRegistry::class)) {
            $dashboard = $this->app->make(DashboardRegistry::class);

            // کارت ۱: تعداد درخواست‌های مشاوره جدید + کل درخواست‌ها در Badge
            $dashboard->addStat(
                DashboardStat::make('leads_new', 'leads::common.menu_title')
                    ->value(static fn (): int => LeadRequest::query()->where('status', 'new')->count())
                    ->badge(static fn (): string => (string) LeadRequest::query()->count(), 'success')
                    ->icon('bi-bullseye')
                    ->variant('success')       // primary | success | info | warning | danger | secondary
                    ->route('leads.index')     // کلیک روی کارت کاربر را به این مسیر می‌برد
                    ->permission('leads.view') // فقط برای کاربران دارای مجوز نمایش داده می‌شود
                    ->order(25)
            );
        }
    }
}
```

### مثال واقعی: ساخت و ثبت یک ویجت جدول (DashboardWidget)

#### گام ۱ — ثبت ویجت در ServiceProvider

```php
use Gamino\Panel\Modules\Dashboard\Support\DashboardRegistry;
use Gamino\Panel\Modules\Dashboard\Support\DashboardWidget;
use Modules\Leads\Models\LeadRequest;

$this->app->make(DashboardRegistry::class)->addWidget(
    DashboardWidget::make('recent_leads', 'آخرین درخواست‌های مشاوره')
        ->view('leads::widgets.recent', static fn (): array => [
            'leads' => LeadRequest::query()->with('service')->latest()->limit(5)->get(),
        ])
        ->col('col-12 col-xl-6')
        ->icon('bi-bullseye')
        ->permission('leads.view')
        ->order(30)
);
```

#### گام ۲ — فایل ویوی ویجت (`Modules/Leads/resources/views/widgets/recent.blade.php`)

```blade
<x-core::ui.card :title="$widgetTitle" :icon="$widgetIcon" :flush="true">
    <x-core::ui.table
        :headers="['نام', 'خدمت', 'وضعیت']"
        :is-empty="$leads->isEmpty()"
        empty-text="درخواستی ثبت نشده است."
    >
        @foreach ($leads as $lead)
            <tr>
                <td>
                    <a href="{{ route('leads.show', $lead) }}" class="fw-semibold text-decoration-none">
                        {{ $lead->name }}
                    </a>
                </td>
                <td class="text-muted small">{{ $lead->service?->title ?? '—' }}</td>
                <td><span class="badge bg-primary-subtle text-primary">{{ $lead->status }}</span></td>
            </tr>
        @endforeach
    </x-core::ui.table>
</x-core::ui.card>
```

---

## ۲. سیستم اعلان‌های پنل و ایمیل (`NotificationService`)

زنگوله اعلان‌ها به‌صورت خودکار در هدر پنل (`core::partials.topbar`) قرار دارد و تعداد اعلان‌های خوانده‌نشده، لیست آخرین اعلان‌ها و دکمه «خواندن همه» را نمایش می‌دهد.

### مثال واقعی: ارسال اعلان هنگام ثبت درخواست مشاوره (`LeadService`)

```php
<?php

namespace Modules\Leads\Services;

use Gamino\Panel\Modules\Core\Services\NotificationService;
use Illuminate\Support\Facades\Route;
use Modules\Leads\Models\LeadRequest;

class LeadService
{
    public function submit(array $data, ?string $ipAddress = null): LeadRequest
    {
        $lead = LeadRequest::query()->create([
            'service_id' => $data['service_id'] ?? null,
            'name' => (string) $data['name'],
            'phone' => $data['phone'] ?? null,
            'details' => (string) $data['details'],
            'status' => 'new',
            'ip_address' => $ipAddress,
        ]);

        if (app()->bound(NotificationService::class)) {
            app(NotificationService::class)->notifyAdmins(
                title: 'درخواست مشاوره جدید: '.$lead->name,
                body: mb_substr((string) ($lead->subject ?: $lead->details), 0, 160),
                url: Route::has('leads.show') ? route('leads.show', $lead) : null,
                type: 'success',          // info | success | warning | danger
                icon: 'bi-briefcase-fill',
                permission: 'leads.view', // فقط مدیرانی که دسترسی leads.view دارند می‌بینند
                sendEmail: true,          // ارسال هم‌زمان ایمیل هشدار (AdminAlertMail)
            );
        }

        return $lead;
    }
}
```

### مثال: ارسال اعلان اختصاصی برای یک کاربر خاص (بدون ایمیل)

```php
app(NotificationService::class)->notifyAdmins(
    title: 'خروجی اکسل شما آماده شد',
    body: 'فایل گزارش ماهانه آماده دانلود است.',
    url: route('reports.download', $report),
    type: 'info',
    icon: 'bi-file-earmark-spreadsheet',
    sendEmail: false,
    userId: auth()->id(), // فقط برای همین کاربر نمایش داده می‌شود
);
```

### تنظیم ایمیل دریافت اعلان‌ها
در بخش **تنظیمات عمومی ← اطلاعات تماس** فیلد `ایمیل دریافت اعلان‌های پنل` (`contact.notification_email`) قرار دارد. در صورت خالی بودن، از `contact.email` استفاده می‌شود.
