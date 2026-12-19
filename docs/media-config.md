# تنظیمات فایل منیجر (`config/media.php`)

تمامی تنظیمات فایل منیجر به‌صورت متمرکز در فایل کانفیگ اصلی پروژه قرار دارد تا در تمام ماژول‌ها به‌سادگی از طریق `config('media.*')` در دسترس باشد.

- **مسیر فایل کانفیگ:** `config/media.php`

---

## جدول کامل تنظیمات `config/media.php` و `.env`

| کلید کانفیگ (`config('media.*')`) | متغیر `.env` | پیش‌فرض | توضیح و کاربرد |
|---|---|---|---|
| `disks.public` | `MEDIA_PUBLIC_DISK` | `'public'` | دیسک ذخیره‌سازی فایل‌های عمومی (`public`, `s3`, `minio`, `arvan`, ...) |
| `disks.private` | `MEDIA_PRIVATE_DISK` | `'local'` | دیسک ذخیره‌سازی فایل‌های خصوصی (غیرقابل دسترس مستقیم از وب) |
| `cdn_url` | `MEDIA_CDN_URL` | `null` | آدرس پایه CDN یا سرور فایل جداگانه برای فایل‌های عمومی |
| `base_directory` | `MEDIA_BASE_DIRECTORY` | `'media'` | پوشه پایه ذخیره فایل‌ها داخل دیسک انتخابی |
| `temporary_url_minutes` | `MEDIA_TEMP_URL_MINUTES` | `15` | مدت زمان اعتبار لینک‌های امضاشده و زمان‌دار (بر حسب دقیقه) |
| `max_file_size_kb` | `MEDIA_MAX_FILE_SIZE_KB` | `20480` | حداکثر حجم مجاز هر فایل هنگام آپلود بر حسب کیلوبایت (پیش‌فرض ۲۰ مگابایت) |
| `allowed_extensions` | — | آرایه | لیست سفید پسوندهای مجاز (`jpg`, `png`, `webp`, `pdf`, `zip`, `mp4`, ...) |
| `allowed_mimes` | — | آرایه | لیست سفید MIME واقعی فایل‌ها جهت جلوگیری از جعل پسوند سمت سرور |
| `blocked_extensions` | — | آرایه | لیست سیاه پسوندهای خطرناک و اجرایی (`php`, `svg`, `html`, `js`, `exe`, `sh`, ...) |
| `image.auto_generate_variants` | `MEDIA_AUTO_VARIANTS` | `true` | ساخت خودکار سایزهای `thumb`, `medium`, `large` پس از آپلود هر تصویر |
| `image.default_quality` | `MEDIA_IMAGE_QUALITY` | `84` | کیفیت فشرده‌سازی پیش‌فرض تصاویر خروجی (`1` تا `100`) |
| `image.convert_to_webp` | `MEDIA_CONVERT_WEBP` | `false` | تبدیل خودکار واریانت‌های تصویر به فرمت سبک `WebP` |
| `image.crop_on_upload` | `MEDIA_CROP_ON_UPLOAD` | `false` | فعال‌سازی سراسری پنجره کراپ تصویر پیش از آپلود در فایل منیجر |
| `image.crop_aspect_ratio` | `MEDIA_CROP_ASPECT_RATIO` | `null` | نسبت ابعاد پیش‌فرض کراپ (`1` مربعی، `'4/3'`، `'16/9'` یا خالی برای آزاد) |
| `image.variants` | — | `thumb`, `medium`, `large` | تعریف ابعاد، کیفیت و حالت برش (`contain` یا `cover`) برای هر واریانت |
| `per_page` | — | `24` | تعداد فایل نمایش‌داده‌شده در هر صفحه از فایل منیجر و مودال |

## متغیرهای محیطی (`.env`)

```dotenv
# دیسک ذخیره‌سازی فایل‌های عمومی و خصوصی (local, public, s3, minio, ...)
MEDIA_PUBLIC_DISK=public
MEDIA_PRIVATE_DISK=local

# آدرس اختیاری CDN یا سرور فایل جداگانه برای فایل‌های عمومی
MEDIA_CDN_URL=

# پوشه پایه ذخیره فایل‌ها و مدت اعتبار لینک زمان‌دار (به دقیقه)
MEDIA_BASE_DIRECTORY=media
MEDIA_TEMP_URL_MINUTES=15

# حداکثر حجم مجاز هر فایل (کیلوبایت) — پیش‌فرض 20MB
MEDIA_MAX_FILE_SIZE_KB=20480

# تولید خودکار واریانت‌های تصویر (thumb, medium, large)
MEDIA_AUTO_VARIANTS=true
MEDIA_IMAGE_QUALITY=84
MEDIA_CONVERT_WEBP=false

# فعال‌سازی کراپ تصویر پیش از آپلود (سراسری)
MEDIA_CROP_ON_UPLOAD=true

# نسبت ابعاد پیش‌فرض کراپ (خالی = آزاد | مثال: 1 یا 4/3 یا 16/9)
MEDIA_CROP_ASPECT_RATIO=
```

---

## امنیت و لیست مجاز فایل‌ها

در `config/media.php` سه کلید امنیتی برای جلوگیری از آپلود فایل‌های خطرناک وجود دارد:

- `allowed_extensions`: لیست سفید پسوندهای مجاز (`jpg`, `png`, `webp`, `pdf`, `zip`, `mp4`, ...).
- `allowed_mimes`: بررسی نوع واقعی فایل (Real MIME Type) سمت سرور.
- `blocked_extensions`: مسدودسازی کامل پسوندهای اجرایی و خطرناک (`php`, `svg`, `html`, `js`, `exe`, `sh`, ...).

---

## واریانت‌های خودکار تصویر

وقتی `MEDIA_AUTO_VARIANTS=true` باشد، برای هر تصویر آپلودشده به‌صورت خودکار سه واریانت با GD ساخته می‌شود:

| نام واریانت | عرض (px) | ارتفاع (px) | حالت (`mode`) | کیفیت |
|---|---|---|---|---|
| `thumb` | `320` | `320` | `contain` | `84` |
| `medium` | `800` | `600` | `contain` | `84` |
| `large` | `1600` | `1200` | `contain` | `86` |

> **نکته:** می‌توانید در `config/media.php` واریانت‌های جدید تعریف کنید یا `mode` را روی `cover` (برش مرکزی دقیق) بگذارید.
