# انتخابگر و مودال فایل منیجر

مودال فایل منیجر (`<x-media::modal />`) به‌صورت خودکار در لایه `core::layouts.admin` قرار گرفته است و شامل امکانات زیر است:

- جستجو و صفحه‌بندی فایل‌ها
- مدیریت پوشه‌بندی درختی (ساخت پوشه/زیرپوشه، مسیر راهنما و حذف پوشه)
- حذف مستقیم فایل از داخل مودال با پنجره تأیید
- کراپ تعاملی تصویر پیش از آپلود (با امکان تغییر نسبت ابعاد، چرخش، زوم و رد کردن کراپ)
- اعتبارسنجی خودکار نوع فایل (مثلاً جلوگیری از آپلود PDF در فیلد تصویر)

---

## استفاده از کامپوننت `<x-media::picker>` در فرم‌ها

### ۱. انتخاب تکی تصویر با کراپ مربعی `1:1` (مناسب آواتار و لوگو)

```blade
<x-media::picker
  name="avatar_media_id"
  id="avatarMediaId"
  :label="__('auth::profile.avatar')"
  :hint="__('auth::profile.avatar_hint')"
  :value="$avatarMediaId"
  :preview-url="$avatarUrl"
  :file-name="$avatarName"
  type="image"
  visibility="public"
  :crop="true"
  crop-aspect-ratio="1"
/>
```

### ۲. انتخاب فایل سند (PDF, Word, ZIP) بدون کراپ

```blade
<x-media::picker
  name="attachment_media_id"
  label="فایل پیوست"
  type="document"
  visibility="private"
  :crop="false"
/>
```

### ۳. انتخاب چندتایی (گالری تصاویر)

```blade
<x-media::picker
  name="gallery_media_ids"
  label="گالری تصاویر"
  type="image"
  visibility="public"
  :multiple="true"
  :crop="true"
  crop-aspect-ratio="16/9"
/>
```

---

## جدول ویژگی‌های (Props) کامپوننت `<x-media::picker>`

| ویژگی | نوع | پیش‌فرض | توضیح |
|---|---|---|---|
| `name` | `string` | الزامی | نام فیلد `hidden` که شناسه (یا شناسه‌های جداشده با کاما) را ارسال می‌کند |
| `id` | `?string` | خودکار | شناسه HTML فیلد |
| `label` | `?string` | `null` | برچسب فیلد (از طریق `__('...')`) |
| `hint` | `?string` | `null` | متن راهنما زیر نام فایل |
| `value` | `int\|string\|array\|null` | `null` | مقدار اولیه (`media_id`) |
| `previewUrl` | `?string` | `null` | آدرس پیش‌نمایش فعلی |
| `fileName` | `?string` | `null` | نام فایل انتخاب‌شده فعلی |
| `type` | `string` | `''` | محدودیت نوع فایل: `image`, `document`, `video`, `audio` یا خالی (همه) |
| `visibility` | `string` | `'public'` | سطح دسترسی فایل: `public` یا `private` |
| `multiple` | `bool` | `false` | انتخاب چند فایل هم‌زمان |
| `crop` | `?bool` | `null` | `true` = فعال، `false` = غیرفعال، `null` = پیروی از `config('media.image.crop_on_upload')` |
| `cropAspectRatio` | `string\|int\|float\|null` | `null` | نسبت پیش‌فرض کراپ مثل `1`، `'4/3'`، `'16/9'` یا خالی برای حالت آزاد |
| `accept` | `string` | `''` | ویژگی `accept` برای input آپلود |
| `errorBag` | `string` | `'default'` | نام Error Bag برای نمایش خطای ولیدیشن |

---

## فراخوانی مستقیم با جاوااسکریپت (`window.GaminoMedia`)

برای دکمه‌های سفارشی یا اتصال به ادیتورهایی مثل CKEditor:

```js
window.GaminoMedia.open({
  multiple: false,
  type: 'image',           // 'image' | 'document' | 'video' | 'audio' | ''
  visibility: 'public',    // 'public' | 'private'
  folderId: '',            // اختیاری: باز شدن مستقیم روی یک پوشه خاص
  crop: true,              // اختیاری: override تنظیم سراسری کراپ
  cropAspectRatio: '16/9', // اختیاری: نسبت پیش‌فرض کراپ
  onSelect(files) {
    const file = files[0];
    console.log(file.id, file.url, file.thumb_url, file.indirect_url, file.temporary_url);
  },
});
```
