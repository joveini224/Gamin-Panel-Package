# تنظیمات تم و رنگ اصلی پنل (Theme & Accent Color)

تنظیمات **رنگ اصلی برند (Accent Color)** و **حالت نمایش پیش‌فرض (روشن / تاریک)** در پنل به‌صورت متمرکز از طریق `.env` و فایل `Modules/Core/config/config.php` مدیریت می‌شوند.

---

## ۱. تغییر رنگ و حالت پیش‌فرض از `.env`

برای تغییر رنگ کل پنل (یا حالت روشن/تیره پیش‌فرض)، کلیدهای زیر را در فایل `.env` تنظیم کنید:

```dotenv
# حالت نمایش پیش‌فرض برای کاربران جدید (light یا dark)
CORE_THEME_MODE=light

# رنگ اصلی برند پنل (پیش‌فرض: indigo)
CORE_THEME_ACCENT=indigo
```

> **نکته:** اگر کش کانفیگ لاراول فعال است (`php artisan config:cache`)، پس از تغییر `.env` دستور `php artisan config:clear` را اجرا کنید تا تغییر اعمال شود.

---

## ۲. جدول تنظیمات `Modules/Core/config/config.php`

در بخش `'theme'` فایل `Modules/Core/config/config.php` کلیدهای زیر تعریف شده‌اند:

| کلید | پیش‌فرض | توضیح |
|---|---|---|
| `core.theme.default_mode` | `env('CORE_THEME_MODE', 'light')` | حالت نمایش پیش‌فرض پنل (`'light'` یا `'dark'`) هنگام اولین ورود کاربر |
| `core.theme.default_accent` | `env('CORE_THEME_ACCENT', 'indigo')` | کلید رنگ اصلی برند پنل (از لیست ۲۴ رنگ آماده زیر) |
| `core.theme.allow_user_accent_switch` | `false` | کنترل اجازه تغییر رنگ توسط کاربر در مرورگر (`localStorage` و پنل شخصی‌سازی) |

### رفتار `allow_user_accent_switch`

- **`false` (پیش‌فرض):**
  - رنگ تنظیم‌شده در `CORE_THEME_ACCENT` به‌صورت سراسری برای تمام کاربران اعمال می‌شود.
  - هر رنگی که قبلاً در `localStorage` مرورگر (`nova_admin_prefs_v1`) ذخیره شده باشد نادیده گرفته می‌شود.
- **`true`:**
  - کاربر می‌تواند رنگ دلخواه خود را انتخاب کند و انتخابش در `localStorage` ذخیره می‌شود.
  - مقدار `CORE_THEME_ACCENT` به‌عنوان رنگ پیش‌فرض و رنگ بازنشانی (Reset) استفاده می‌شود.

---

## ۳. لیست ۲۴ رنگ آماده (Accent Presets)

تمام مقادیر زیر به‌صورت آماده در `public/assets/css/admin.css` تعریف شده‌اند و می‌توانید هرکدام را مستقیم در `CORE_THEME_ACCENT` قرار دهید:

| کلید (`CORE_THEME_ACCENT`) | نام فارسی | کد رنگ اصلی (`--brand-600`) |
|---|---|---|
| `indigo` | نیلی (پیش‌فرض) | `#4f46e5` |
| `royal` | آبی سلطنتی | `#2563eb` |
| `cobalt` | آبی کبالت | `#1d4ed8` |
| `sky` | آبی آسمانی | `#0284c7` |
| `cyan` | فیروزه‌ای روشن | `#0891b2` |
| `ocean` | اقیانوسی | `#0e7490` |
| `teal` | سبز آبی | `#0d9488` |
| `emerald` | زمردی | `#059669` |
| `green` | سبز کلاسیک | `#16a34a` |
| `forest` | سبز جنگلی | `#15803d` |
| `lime` | سبز لیمویی | `#65a30d` |
| `olive` | زیتونی | `#4d7c0f` |
| `amber` | کهربایی | `#d97706` |
| `gold` | طلایی تیره | `#b45309` |
| `orange` | نارنجی | `#ea580c` |
| `coral` | مرجانی | `#e0523c` |
| `red` | قرمز | `#dc2626` |
| `crimson` | زرشکی | `#b91c1c` |
| `rose` | رز | `#e11d48` |
| `pink` | صورتی | `#db2777` |
| `fuchsia` | ارغوانی | `#c026d3` |
| `purple` | بنفش | `#9333ea` |
| `violet` | بنفش یاسی | `#7c3aed` |
| `slate` | گرافیتی | `#334155` |

---

## ۴. افزودن رنگ اختصاصی برند (خارج از ۲۴ رنگ آماده)

اگر رنگ سازمانی شما جزو پالت‌های آماده نیست:

1. در فایل `public/assets/css/admin.css` یک بلوک `[data-accent="..."]` جدید تعریف کنید:
   ```css
   [data-accent="brand"] {
     --brand-50: #f0f7ff;
     --brand-100: #dbeafe;
     --brand-500: #3b82f6;
     --brand-600: #2563eb;
     --brand-700: #1d4ed8;
     --brand-rgb: 37, 99, 235;
   }
   ```
2. در فایل `public/assets/js/app.js` کلید جدید را به آرایه `FALLBACK_ACCENT_PRESETS` اضافه کنید:
   ```js
   { key: "brand", hex: "#2563eb", fa: "رنگ سازمانی", en: "Brand" }
   ```
3. در فایل `.env` مقدار `CORE_THEME_ACCENT=brand` را قرار دهید.

---

## ۵. فایل‌های مرتبط

- کانفیگ ماژول Core: `Modules/Core/config/config.php`
- نمونه متغیرهای محیطی: `.env.example`
- لی‌اوت‌های اصلی پنل (تزریق `window.NOVA_THEME_CONFIG`):
  - `Modules/Core/resources/views/layouts/admin.blade.php`
  - `Modules/Core/resources/views/layouts/auth.blade.php`
- استایل‌ها و متغیرهای CSS: `public/assets/css/admin.css`
- مدیریت تم در کلاینت: `public/assets/js/app.js`
