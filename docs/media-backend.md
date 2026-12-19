# اتصال مدیا به مدل‌ها و سرویس بک‌اند

## اتصال فایل‌ها به مدل‌های Eloquent (`HasMedia`)

کافی است Trait `Gamino\Panel\Modules\Media\Traits\HasMedia` را به مدل خود اضافه کنید:

```php
<?php

namespace Modules\Content\Models;

use Gamino\Panel\Modules\Media\Traits\HasMedia;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasMedia;
}
```

### جدول متدهای `HasMedia`

| متد | توضیح و کاربرد |
|---|---|
| `syncMedia($ids, $collection = 'default')` | جایگزینی کامل فایل‌های یک کالکشن (تکی `int\|null` یا آرایه شناسه‌ها) |
| `attachMedia($ids, $collection = 'default')` | افزودن یک یا چند فایل به کالکشن بدون حذف فایل‌های قبلی |
| `detachMedia($ids = null, $collection = 'default')` | جدا کردن فایل‌های مشخص (یا کل فایل‌های کالکشن اگر `$ids = null`) از مدل |
| `getMedia($collection = 'default')` | دریافت کالکشن مدل‌های `Media` متصل به این بخش |
| `getFirstMedia($collection = 'default')` | دریافت اولین فایل متصل به کالکشن |
| `getFirstMediaUrl($collection = 'default', $variant = null)` | دریافت آدرس آماده نمایش اولین فایل (واریانت دلخواه مثل `'thumb'` یا اصل فایل) |

### مثال‌های کاربردی `HasMedia`

```php
// جایگزینی تکی (مثلاً تصویر شاخص)
$post->syncMedia($request->integer('cover_media_id') ?: null, 'cover');

// جایگزینی چندتایی (گالری که شناسه‌ها با کاما از picker آمده‌اند)
$ids = array_filter(explode(',', (string) $request->input('gallery_media_ids')));
$post->syncMedia($ids, 'gallery');

// افزودن بدون حذف قبلی‌ها
$post->attachMedia($mediaId, 'attachments');

// دریافت آدرس تصویر (واریانت thumb یا اصل فایل)
$thumbUrl = $post->getFirstMediaUrl('cover', 'thumb');
$originalUrl = $post->getFirstMediaUrl('cover');

// دریافت کل فایل‌های یک کالکشن
$gallery = $post->getMedia('gallery');

// حذف ارتباط فایل‌ها از کالکشن
$post->detachMedia(null, 'gallery');
```

### مثال کامل و آماده کپی: فرم + کنترلر برای تصویر شاخص (`cover`)

**۱. در Blade (صفحه ویرایش):**
```blade
@php($cover = $post->getFirstMedia('cover'))

<x-media::picker
  name="cover_media_id"
  label="تصویر شاخص"
  type="image"
  visibility="public"
  :value="$cover?->id"
  :preview-url="$cover?->url('thumb')"
  :file-name="$cover?->original_name"
  :crop="true"
  crop-aspect-ratio="16/9"
/>
```

**۲. در Controller (ذخیره در `store` یا `update`):**
```php
public function update(UpdatePostRequest $request, Post $post)
{
    $post->update($request->validated());

    // اتصال تصویر شاخص انتخاب‌شده (یا حذف آن در صورت خالی بودن)
    $post->syncMedia($request->integer('cover_media_id') ?: null, 'cover');

    return redirect()->route('posts.index')->with('success', 'مقاله با موفقیت ذخیره شد.');
}
```

**۳. نمایش در Blade (فرانت‌اند یا صفحه جزئیات):**
```blade
<img src="{{ $post->getFirstMediaUrl('cover', 'thumb') }}" alt="{{ $post->title }}">
```

---

## استفاده مستقیم از `MediaService`

```php
use Gamino\Panel\Modules\Media\Services\MediaService;

public function store(Request $request, MediaService $mediaService)
{
    // آپلود مستقیم از درخواست
    $media = $mediaService->upload($request->file('file'), [
        'visibility' => 'public',   // یا 'private'
        'folder_id' => $request->integer('folder_id') ?: null,
        'type' => 'image',          // اختیاری: اعتبارسنجی نوع فایل
        'alt' => 'توضیح تصویر',
    ]);

    // ساخت واریانت دلخواه از تصویر
    $mediaService->resize(
        media: $media,
        width: 600,
        height: 400,
        mode: 'cover',              // 'cover' یا 'contain'
        variantName: 'card',
        quality: 85,
        format: 'webp',
    );

    // انواع لینک خروجی
    $smartUrl = $media->url('thumb');              // عمومی: مستقیم/CDN | خصوصی: لینک زمان‌دار
    $indirectUrl = $media->indirectUrl();          // لینک غیرمستقیم پروکسی
    $downloadUrl = $media->indirectUrl(download: true);
    $tempUrl = $media->temporaryUrl(minutes: 30);  // لینک امضاشده با انقضا

    // حذف (Soft Delete) یا حذف فیزیکی کامل
    $mediaService->delete($media, force: false);
}
```

### جدول آپشن‌های `MediaService::upload()` و `MediaService::resize()`

**آپشن‌های آرایه دوم `$mediaService->upload($file, array $options)`:**

| کلید | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `visibility` | `'public'` | سطح دسترسی فایل: `'public'` (عمومی) یا `'private'` (خصوصی) |
| `folder_id` | `null` | شناسه پوشه مقصد در فایل منیجر (`null` = ریشه) |
| `type` | `null` | اعتبارسنجی اجباری نوع فایل: `'image'`, `'document'`, `'video'`, `'audio'` |
| `alt` | `null` | متن جایگزین (Alt) برای سئو و دسترس‌پذیری |
| `title` | نام فایل | عنوان نمایشی فایل |

**پارامترهای `$mediaService->resize(...)`:**

| پارامتر | پیش‌فرض | توضیح و کاربرد |
|---|---|---|
| `media` | الزامی | نمونه مدل `Media` |
| `width` / `height` | الزامی | عرض و ارتفاع مقصد به پیکسل |
| `mode` | `'contain'` | `'contain'` (حفظ تناسب بدون برش) یا `'cover'` (برش مرکزی دقیق به اندازه هدف) |
| `variantName` | خودکار | نام دلخواه برای ذخیره واریانت (مثلاً `'card'`) |
| `quality` | `config('media.image.default_quality')` | کیفیت تصویر خروجی (`1` تا `100`) |
| `format` | فرمت اصلی | تغییر فرمت خروجی (مثلاً `'webp'`, `'jpg'`, `'png'`) |

---

## مسیرهای (Routes) فایل منیجر

### مسیرهای ادمین (نیازمند `auth` و دسترسی‌های `media.*`)

تمام مسیرهای مدیریت فایل‌ها با Spatie Permission محافظت می‌شوند (`media.view`، `media.create`، `media.update`، `media.delete` — نقش `super-admin` دسترسی کامل دارد) و زیرمنوی «مدیریت فایل‌ها» در منوی «تنظیمات» فقط برای کاربران دارای دسترسی `media.view` نمایش داده می‌شود.

| متد | مسیر | نام Route | کاربرد |
|---|---|---|---|
| `GET` | `/admin/media` | `media.index` | صفحه مدیریت فایل‌ها (و API JSON برای مودال) |
| `POST` | `/admin/media/upload` | `media.upload` | آپلود فایل (`files[]`, `file`, یا `upload` برای CKEditor) |
| `PUT` | `/admin/media/{media}` | `media.update` | ویرایش متادیتای فایل (`alt`, `folder_id`, ...) |
| `POST` | `/admin/media/{media}/resize` | `media.resize` | ساخت واریانت تغییر اندازه داده‌شده |
| `POST` | `/admin/media/{media}/temporary-link` | `media.temporary-link` | تولید لینک زمان‌دار |
| `DELETE` | `/admin/media/{media}` | `media.destroy` | حذف فایل |
| `POST` | `/admin/media/folders` | `media.folders.store` | ایجاد پوشه / زیرپوشه (`name`, `parent_id`) |
| `DELETE` | `/admin/media/folders/{folder}` | `media.folders.destroy` | حذف پوشه |

### مسیرهای تحویل فایل

| متد | مسیر | نام Route | کاربرد |
|---|---|---|---|
| `GET` | `/media/{uuid}/{variant?}` | `media.show` | نمایش غیرمستقیم (Inline) |
| `GET` | `/media/{uuid}/download/{variant?}` | `media.download` | دانلود اجباری با هدرهای امنیتی |
| `GET` | `/media/signed/{uuid}` | `media.signed` | لینک امضاشده و زمان‌دار (`signed` middleware) |
