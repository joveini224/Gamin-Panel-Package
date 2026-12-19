# کامپوننت‌های رابط کاربری و فرم (`Core`)

ماژول `Core` مجموعه‌ای از کامپوننت‌های Blade آماده و یکدست در اختیار شما قرار می‌دهد تا نیازی به تکرار کدهای HTML و کلاس‌های Bootstrap نباشد.

---

## کامپوننت‌های UI (`x-core::ui.*`)

| کامپوننت | کاربرد و ویژگی‌های کلیدی (`Props`) |
|---|---|
| `x-core::ui.page-header` | هدر صفحه: `title`، `subtitle`، `:breadcrumbs` (جایگزینی دستی بردکرامب) و اسلات `actions` |
| `x-core::ui.card` | کارت استاندارد: `title`، `subtitle`، `icon` (کلاس `bi-*`) و اسلات `actions` |
| `x-core::ui.button` | دکمه: `type` (`button`/`submit`)، `variant` (`primary`, `outline-primary`, `danger`, `light-subtle-border`, ...)، `size` (`sm`/`lg`)، `icon`، `label`، `:block` |
| `x-core::ui.badge` | نشان وضعیت: `text`، `variant` (`primary`, `success`, `warning`, `danger`, `info`, `secondary`)، `icon` |
| `x-core::ui.alert` | باکس اعلان: `variant`، `message`، `icon`، `:dismissible` (پیش‌فرض `false`) |
| `x-core::ui.avatar` | آواتار کاربر: `name` (برای حروف جایگزین)، `src` (آدرس تصویر)، `size` (`sm`/`md`/`lg`)، `tone`، `:online` |
| `x-core::ui.stat-card` | کارت آمار داشبورد: `title`، `value`، `icon`، `trend`، `variant` |
| `x-core::ui.table` | جدول واکنش‌گرا ساده با وضعیت خالی (`emptyText`) |
| `x-core::ui.locale-switcher` | منوی انتخاب زبان همراه با پرچم SVG (به‌صورت خودکار از `config/locales.php` خوانده می‌شود) |

### نمونه استفاده از هدر صفحه، کارت، دکمه و هشدار (آماده کپی)

```blade
<x-core::ui.page-header title="مدیریت محصولات" subtitle="لیست و ویرایش محصولات فروشگاه">
  <x-slot:actions>
    <a href="{{ route('products.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg me-1"></i>
      افزودن محصول
    </a>
  </x-slot:actions>
</x-core::ui.page-header>

@if (session('status'))
  <x-core::ui.alert variant="success" :message="session('status')" :dismissible="true" class="mb-3" />
@endif

<x-core::ui.card :title="__('core::common.settings')" icon="bi-sliders">
  <x-core::ui.button
    type="submit"
    variant="primary"
    icon="bi-check2-circle"
    :label="__('core::common.save_changes')"
  />
</x-core::ui.card>
```

---

## کامپوننت‌های فرم (`x-core::form.*`)

| کامپوننت | کاربرد و ویژگی‌های کلیدی (`Props`) |
|---|---|
| `x-core::form.input` | فیلد ورودی: `name`، `type` (`text`, `email`, `number`, `date`, ...)، `label`، `value`، `placeholder`، `icon`، `hint`، `:ltr`، `:required`، `:autocomplete` (پیش‌فرض `false` برای غیرفعال‌سازی autofill مرورگر؛ مقدار `true` یا رشته مثل `'email'` برای فعال‌سازی)، `errorBag` |
| `x-core::form.password` | فیلد رمز عبور با دکمه چشم نمایش/مخفی‌سازی: `name`، `label`، `placeholder`، `icon`، `hint`، `:required`، `:autocomplete` (پیش‌فرض `false` ← `new-password`؛ یا `'current-password'`)، `errorBag` |
| `x-core::form.textarea` | فیلد چندخطی: `name`، `label`، `value`، `rows`، `placeholder`، `hint`، `:required`، `:autocomplete` (پیش‌فرض `false`)، `errorBag` |
| `x-core::form.select` | لیست کشویی: `name`، `label`، `:options` (`['val' => 'عنوان']`)، `:selected`، `placeholder`، `:multiple` (انتخاب چندتایی)، `:enhanced` (سلکت‌باکس پیشرفته `GaminoSelect` با چیپ و جستجو)، `:searchable`، `:clearable`، `:creatable`، `:required`، `:autocomplete` (پیش‌فرض `false`)، `errorBag` |
| `x-core::form.checkbox` | چک‌باکس یا سوییچ: `name`، `label`، `value`، `:checked`، `:switch` (`true` برای حالت کلید کشویی)، `hint` |

### نمونه فرم کامل با کامپوننت‌ها

```blade
<div class="row g-3">
  <div class="col-md-6">
    <x-core::form.input
      name="name"
      :label="__('core::common.name')"
      icon="bi-person"
      :value="$user->name"
    />
  </div>

  <div class="col-md-6">
    <x-core::form.input
      name="email"
      type="email"
      :label="__('core::common.email')"
      icon="bi-envelope"
      :ltr="true"
      :value="$user->email"
    />
  </div>

  <div class="col-md-6">
    <x-core::form.select
      name="role"
      label="نقش کاربری"
      :options="['admin' => 'مدیر', 'editor' => 'ویرایشگر']"
      :selected="$user->role"
    />
  </div>

  <div class="col-md-6 d-flex align-items-end">
    <x-core::form.checkbox
      name="is_active"
      label="حساب فعال باشد"
      :checked="true"
      :switch="true"
    />
  </div>
</div>
```


---

## اعلان‌های شناور (Toastr) برای نتیجه عملیات

تمامی پیام‌های نتیجه عملیات (موفقیت، خطا، هشدار و اطلاع‌رسانی) به‌صورت خودکار با ظاهر **Toastr** (همراه با نوار زمان، مکث هنگام هاور و پشتیبانی RTL/LTR و حالت تاریک) نمایش داده می‌شوند.

### ارسال از کنترلر لاراول (بدون نیاز به کد اضافی در Blade)

```php
return back()->with('success', 'تغییرات با موفقیت ذخیره شد.');
return back()->with('error', 'خطایی در انجام عملیات رخ داد.');
return back()->with('warning', 'لطفاً اطلاعات را دوباره بررسی کنید.');
return back()->with('info', 'لینک موقت ایجاد شد.');
```

### فراخوانی مستقیم در جاوااسکریپت

`window.GaminoApp.toast(message, variant)` دو پارامتر می‌گیرد: متن پیام (`message`) و رنگ/نوع اعلان (`'success'`، `'danger'`، `'warning'`، `'info'` یا `'primary'`).

```js
window.GaminoApp.toast('فایل با موفقیت حذف شد.', 'success');
window.GaminoApp.toast('خطا در برقراری ارتباط با سرور.', 'danger');
window.GaminoApp.toast('حجم فایل بیش از حد مجاز است.', 'warning');
window.GaminoApp.toast('لینک کپی شد.', 'info');
```
