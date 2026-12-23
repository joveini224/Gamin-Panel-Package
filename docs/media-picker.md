# انتخابگر و مودال فایل منیجر

مودال فایل منیجر (`<x-media::modal />`) به‌صورت خودکار در لایه `core::layouts.admin` قرار گرفته است و شامل جستجو، صفحه‌بندی، پوشه‌بندی درختی، حذف با تاییدیه، کراپ تعاملی و سازگاری کامل با `CORE_ENCODE_IDS=true` است.

![حالت‌های انتخابگر فایل منیجر و اتصال به ادیتور](/vendor/gamino-panel/docs/media-gallery-editor.svg)

---

## ۱. انتخاب تکی تصویر با کراپ مربعی `1:1` (آواتار / تصویر شاخص)

```blade
<x-media::picker
  name="featured_image_id"
  id="featuredImageId"
  :label="__('services::common.fields.featured_image')"
  :value="$service->featured_image_id"
  :preview-url="$service->featuredImage?->url('thumb')"
  :file-name="$service->featuredImage?->original_name"
  type="image"
  visibility="public"
  :crop="true"
  crop-aspect-ratio="1"
/>
```

## ۲. انتخاب فایل سند / کاتالوگ (PDF, DOCX, ZIP) بدون کراپ

```blade
<x-media::picker
  name="catalog_file_id"
  :label="__('services::common.fields.catalog_file')"
  :value="$service->catalog_file_id"
  :file-name="$service->catalogFile?->original_name"
  type="document"
  visibility="public"
  :crop="false"
/>
```

## ۳. انتخاب چندتایی — گالری شبکه‌ای (`:multiple="true"`)

در حالت `:multiple="true"` کامپوننت به‌صورت خودکار یک **گالری شبکه‌ای ۳ ستونه** نمایش می‌دهد:
- پیش‌نمایش مربعی همه تصاویر انتخاب‌شده + شمارنده تعداد
- دکمه `×` روی گوشه هر تصویر برای حذف تکی و دکمه «حذف همه»
- افزودن تدریجی تصاویر جدید بدون پاک شدن انتخاب‌های قبلی (با حذف خودکار موارد تکراری)
- بارگذاری خودکار بندانگشتی تصاویر ذخیره‌شده هنگام ویرایش رکورد

### مثال واقعی کامل: ذخیره و نمایش گالری تصاویر (`Portfolio`)

#### ۱) در فرم Blade (`form.blade.php`)
```blade
<x-media::picker
  name="gallery_ids"
  :label="__('portfolio::common.fields.gallery')"
  :value="$project->gallery_ids"
  type="image"
  visibility="public"
  :multiple="true"
/>
```

#### ۲) در مدل (`Project.php`)
```php
protected function casts(): array
{
    return [
        'gallery_ids' => 'array',
    ];
}

public function galleryMedia(): \Illuminate\Database\Eloquent\Collection
{
    $ids = array_values(array_filter((array) $this->gallery_ids));

    return $ids === []
        ? new \Illuminate\Database\Eloquent\Collection
        : \Gamino\Panel\Modules\Media\Models\Media::query()->whereIn('id', $ids)->get();
}
```

#### ۳) در کنترلر (`PortfolioController.php`)
میدل‌ور `DecodeEncodedInputs` شناسه‌های کدگذاری‌شده جداشده با کاما را خودکار به اعداد خام تبدیل می‌کند؛ کافی است رشته را به آرایه عددی تبدیل کنید:

```php
if (is_string($validated['gallery_ids'] ?? null)) {
    $validated['gallery_ids'] = array_values(
        array_filter(array_map('intval', explode(',', $validated['gallery_ids'])))
    );
}
```

---

## ۴. اتصال به ادیتور متن پیشرفته (`SunEditor`)

در کامپوننت `<x-core::form.rich-text />` دو دکمه اختصاصی در نوار ابزار قرار دارند:

```blade
<x-core::form.rich-text
  name="content[fa]"
  label="متن کامل مقاله"
  :value="$post->getTranslation('content', 'fa', false)"
  dir="rtl"
  :height="360"
/>
```

1. **درج تصویر (`gaminoImage`):** انتخاب از فایل منیجر یا وارد کردن لینک مستقیم + متن جایگزین (`alt`) + پیش‌نمایش زنده.
2. **درج رسانه (`gaminoMedia`):** انتخاب ویدیو/صوت/فایل از فایل منیجر یا وارد کردن لینک مستقیم با تبدیل هوشمند HTML:

| ورودی کاربر | خروجی HTML تولیدشده در ادیتور |
|---|---|
| فایل ویدیو (`video.mp4` / `.webm`) | `<video controls><source src="..." /></video>` |
| فایل صوتی (`podcast.mp3` / `.wav`) | `<audio controls><source src="..." /></audio>` |
| لینک آپارات (`https://www.aparat.com/v/XXXXX`) | `<iframe src="https://www.aparat.com/video/video/embed/videohash/XXXXX/vt/frame" ...>` |
| لینک یوتیوب (`https://youtu.be/XXXXX`) | `<iframe src="https://www.youtube.com/embed/XXXXX" ...>` |
| فایل سند (`catalog.pdf` / `.zip`) | `<a href="..." target="_blank" rel="noopener noreferrer">عنوان فایل</a>` |

---

## ۵. جدول ویژگی‌های (Props) کامپوننت `<x-media::picker>`

| ویژگی | نوع | پیش‌فرض | توضیح |
|---|---|---|---|
| `name` | `string` | الزامی | نام فیلد `hidden` که شناسه (یا شناسه‌های جداشده با کاما) را ارسال می‌کند |
| `id` | `?string` | خودکار | شناسه HTML فیلد |
| `label` | `?string` | `null` | برچسب فیلد |
| `hint` | `?string` | `null` | متن راهنما |
| `value` | `int\|string\|array\|null` | `null` | مقدار اولیه (`media_id` یا آرایه شناسه‌ها برای گالری) |
| `previewUrl` | `?string` | `null` | آدرس پیش‌نمایش فعلی (در حالت تکی) |
| `fileName` | `?string` | `null` | نام فایل فعلی (در حالت تکی) |
| `type` | `string` | `''` | محدودیت نوع فایل: `image`, `document`, `video`, `audio` یا خالی (همه) |
| `visibility` | `string` | `'public'` | سطح دسترسی فایل: `public` یا `private` |
| `multiple` | `bool` | `false` | فعال‌سازی حالت گالری شبکه‌ای چندتایی |
| `allowUrl` | `bool` | `true` | نمایش دکمه وارد کردن لینک مستقیم (در حالت تکی) |
| `crop` | `?bool` | `null` | `true` = فعال، `false` = غیرفعال، `null` = پیروی از کانفیگ |
| `cropAspectRatio` | `string\|int\|float\|null` | `null` | نسبت پیش‌فرض کراپ مثل `1`، `'4/3'`، `'16/9'` |
| `accept` | `string` | `''` | ویژگی `accept` برای input آپلود |
| `errorBag` | `string` | `'default'` | نام Error Bag برای نمایش خطای ولیدیشن |

---

## ۶. فراخوانی مستقیم با جاوااسکریپت (`window.GaminoMedia`)

```js
window.GaminoMedia.open({
  multiple: true,
  type: 'image',           // 'image' | 'document' | 'video' | 'audio' | ''
  visibility: 'public',    // 'public' | 'private'
  folderId: '',            // اختیاری: باز شدن مستقیم روی یک پوشه خاص
  crop: true,              // اختیاری: override تنظیم سراسری کراپ
  cropAspectRatio: '16/9', // اختیاری: نسبت پیش‌فرض کراپ
  onSelect(files) {
    files.forEach((file) => {
      console.log(file.id, file.url, file.thumb_url, file.mime_type);
    });
  },
});
```
