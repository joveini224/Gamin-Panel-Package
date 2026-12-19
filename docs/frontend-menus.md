# نمایش و استفاده از منوها در فرانت‌اند (`Menus`)

منوهایی که در پنل مدیریت (مسیر **تنظیمات ← مدیریت منوها**) می‌سازید، به‌صورت کاملاً مستقل از سایدبار پنل ادمین ذخیره و کش می‌شوند و می‌توانید آن‌ها را در هدر، فوتر، منوی موبایل یا هر بخش دلخواه سایت (فرانت‌اند) نمایش دهید.

---

## ۱. نمایش سریع در Blade با کامپوننت `<x-menus::render>`

ساده‌ترین روش برای رندر کردن یک منوی درختی در قالب‌های Blade، استفاده از کامپوننت آماده `x-menus::render` است.

### نمایش بر اساس `slug` یکتا (پیشنهادی برای منوهای دلخواه)

```blade
<x-menus::render slug="header-main" />
```

### نمایش بر اساس جایگاه (`location`)

اگر به منو جایگاه (مثلاً `header`، `footer`، `sidebar` یا `mobile`) اختصاص داده‌اید، می‌توانید بدون وابستگی به `slug` آن را فراخوانی کنید:

```blade
<x-menus::render location="header" />
<x-menus::render location="footer" />
```

> اگر منویی غیرفعال (`is_active = false`) باشد یا هیچ آیتم فعالی نداشته باشد، کامپوننت هیچ خروجی HTML اضافه‌ای تولید نمی‌کند.

---

## ۲. سفارشی‌سازی کلاس‌های CSS و استایل‌دهی

تمام کلاس‌های `<ul>`، زیرمنوها، `<li>`، `<a>` و حالت لینک فعال (`active`) از طریق Props قابل تنظیم هستند تا با هر فریم‌ورک CSS (مثل Bootstrap یا Tailwind) هماهنگ شوند:

```blade
<x-menus::render
  slug="header-main"
  class="site-header-nav"
  list-class="navbar-nav d-flex gap-3"
  submenu-class="dropdown-menu"
  item-class="nav-item"
  link-class="nav-link"
  active-class="active fw-bold"
/>
```

### جدول ویژگی‌های (Props) کامپوننت `<x-menus::render>`

| ویژگی | پیش‌فرض | توضیح |
|---|---|---|
| `slug` | `null` | شناسه یکتای منو (در صورت تنظیم، بر `location` اولویت دارد) |
| `location` | `null` | جایگاه نمایش منو (`header`, `footer`, `sidebar`, `mobile`, `custom`) |
| `list-class` | `'menu-nav'` | کلاس تگ `<ul>` سطح اول |
| `submenu-class` | `'menu-subnav'` | کلاس تگ `<ul>` زیرمنوهای تو در تو |
| `item-class` | `'menu-item'` | کلاس هر تگ `<li>` (در صورت داشتن زیرمنو، کلاس `has-children` نیز اضافه می‌شود) |
| `link-class` | `'menu-link'` | کلاس هر تگ `<a>` |
| `active-class` | `'is-active'` | کلاسی که هنگام تطابق آدرس صفحه فعلی با لینک، به `<li>` و `<a>` اضافه می‌شود |

> لینک‌هایی که با `target="_blank"` تنظیم شده باشند، به‌صورت خودکار همراه با `rel="noopener noreferrer"` رندر می‌شوند.

---

## ۳. دریافت درخت منو در PHP، کنترلر یا API (`MenuService`)

اگر می‌خواهید ساختار HTML کاملاً اختصاصی خودتان را در Blade بنویسید یا خروجی JSON به یک فرانت‌اند جداگانه (مثل React / Vue / Next.js) بدهید، مستقیماً از `Gamino\Panel\Modules\Menus\Services\MenuService` استفاده کنید:

```php
use Gamino\Panel\Modules\Menus\Services\MenuService;

public function home(MenuService $menuService)
{
    // دریافت درخت آیتم‌های فعال بر اساس slug (کش‌شده و بدون N+1 Query)
    $headerItems = $menuService->getTreeBySlug('header-main');

    // دریافت بر اساس جایگاه
    $footerItems = $menuService->getTreeByLocation('footer');

    return view('welcome', compact('headerItems', 'footerItems'));
}
```

### رندر دستی در Blade

هر آیتم در کالکشن برگشتی از نوع `Gamino\Panel\Modules\Menus\Models\MenuItem` است و رابطه `children` آن از قبل به‌صورت درختی بارگذاری شده است:

```blade
<ul class="my-custom-menu">
  @foreach ($headerItems as $item)
    <li class="{{ $item->css_class }}">
      <a href="{{ $item->resolvedUrl() }}" target="{{ $item->target }}">
        @if ($item->icon)
          <i class="bi {{ $item->icon }}"></i>
        @endif
        {{ $item->title }}
      </a>

      @if ($item->children->isNotEmpty())
        <ul>
          @foreach ($item->children as $child)
            <li>
              <a href="{{ $child->resolvedUrl() }}">{{ $child->title }}</a>
            </li>
          @endforeach
        </ul>
      @endif
    </li>
  @endforeach
</ul>
```

### خروجی JSON برای API / SPA

برای تبدیل درخت منو به آرایه استاندارد (مناسب خروجی JSON):

```php
$items = $menuService
    ->getTreeBySlug('header-main')
    ->map(fn ($item): array => $item->toTreeArray())
    ->values();

return response()->json(['data' => $items]);
```

---

## ۴. کش (Cache) و بروزرسانی خودکار

- خروجی `getTreeBySlug()` و `getTreeByLocation()` به‌صورت خودکار به مدت `config('menus.cache_ttl')` (پیش‌فرض **۳۶۰۰ ثانیه / ۱ ساعت**) در کش ذخیره می‌شود.
- هر زمان در پنل مدیریت منویی ویرایش شود یا آیتمی اضافه، ویرایش، حذف یا مرتب‌سازی (Drag & Drop) شود، `MenuService::clearCache()` به‌صورت خودکار کش مربوط به `slug` و `location` آن منو را پاک می‌کند.
- برای تنظیم زمان کش، جایگاه‌ها یا حداکثر عمق درخت، می‌توانید مقادیر `menus.*` را در کانفیگ پکیج تنظیم کنید.
