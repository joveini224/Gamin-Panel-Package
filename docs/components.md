# کامپوننت‌های رابط کاربری و فرم (`Core`)

ماژول `Core` مجموعه‌ای از کامپوننت‌های Blade آماده، دوجهته (`RTL / LTR`) و سازگار با حالت روشن/تاریک در اختیار شما قرار می‌دهد تا بدون تکرار کدهای HTML و Bootstrap، فرم‌ها و صفحات پنل را یکدست بسازید.

![نقشه کامپوننت‌های آماده Blade](/vendor/gamino-panel/docs/components-map.svg)

---

## ۱. کامپوننت‌های UI (`x-core::ui.*`)

| کامپوننت | کاربرد و ویژگی‌های کلیدی (`Props`) |
|---|---|
| `x-core::ui.page-header` | هدر صفحه: `title`، `subtitle`، `:breadcrumbs` و اسلات `actions` |
| `x-core::ui.card` | کارت استاندارد: `title`، `subtitle`، `icon`، `:flush` و اسلات‌های `actions` و `footer` |
| `x-core::ui.button` | دکمه/لینک: `type`، `href`، `variant`، `size` (`sm`/`lg`)، `icon`، `label`، `:block` |
| `x-core::ui.badge` | نشان وضعیت: `text`، `variant` (`primary`, `success`, `warning`, `danger`, `info`, `secondary`)، `icon` |
| `x-core::ui.alert` | باکس اعلان: `variant`، `message`، `icon`، `:dismissible` |
| `x-core::ui.avatar` | آواتار کاربر: `name`، `src`، `size` (`sm`/`md`/`lg`)، `tone`، `:online` |
| `x-core::ui.stat-card` | کارت آمار داشبورد: `title`، `value`، `badge`، `badgeVariant`، `icon`، `variant`، `href` |
| `x-core::ui.table` | جدول واکنش‌گرا ساده: `:headers`، `:is-empty`، `empty-text` |
| `x-core::ui.locale-switcher` | سوییچر زبان پنل همراه با پرچم SVG (خوانده‌شده از `config/locales.php`) |

### مثال آماده: هدر صفحه، کارت، آمار، جدول و دکمه‌ها

```blade
<x-core::ui.page-header title="مدیریت خدمات" subtitle="لیست و ویرایش خدمات شرکت">
  <x-slot:actions>
    <x-core::ui.button :href="route('services.create')" variant="primary" icon="bi-plus-lg">
      خدمت جدید
    </x-core::ui.button>
  </x-slot:actions>
</x-core::ui.page-header>

@if (session('status'))
  <x-core::ui.alert variant="success" :message="session('status')" :dismissible="true" class="mb-3" />
@endif

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <x-core::ui.stat-card
      title="خدمات منتشرشده"
      :value="$publishedCount"
      badge="فعال"
      badge-variant="success"
      icon="bi-briefcase"
      variant="primary"
      :href="route('services.index')"
    />
  </div>
</div>

<x-core::ui.card title="آخرین رکوردها" icon="bi-list-ul" :flush="true">
  <x-core::ui.table
    :headers="['عنوان', 'وضعیت', 'تاریخ']"
    :is-empty="$items->isEmpty()"
    empty-text="موردی یافت نشد."
  >
    @foreach ($items as $item)
      <tr>
        <td class="fw-semibold">{{ $item->title }}</td>
        <td><x-core::ui.badge text="منتشرشده" variant="success" /></td>
        <td class="ltr-inline small text-muted">{{ $item->created_at?->format('Y-m-d') }}</td>
      </tr>
    @endforeach
  </x-core::ui.table>
</x-core::ui.card>
```

---

## ۲. کامپوننت‌های پایه فرم (`x-core::form.*`)

| کامپوننت | کاربرد و ویژگی‌های کلیدی (`Props`) |
|---|---|
| `x-core::form.input` | ورودی متن/عدد/ایمیل/لینک: `name`، `type`، `label`، `value`، `icon`، `hint`، `:ltr`، `:required` |
| `x-core::form.password` | رمز عبور با دکمه نمایش/مخفی‌سازی: `name`، `label`، `icon`، `:required` |
| `x-core::form.textarea` | متن چندخطی: `name`، `label`، `value`، `rows`، `:ltr` |
| `x-core::form.select` | لیست کشویی: `name`، `label`، `:options`، `:selected`، `placeholder`، `:multiple`، `:enhanced`، `:searchable` |
| `x-core::form.checkbox` | چک‌باکس یا کلید کشویی (`:switch="true"`): `name`، `label`، `:checked`، `hint` |
| `x-core::form.switch` | کلید کشویی مستقل (با ارسال مقدار `0`/`1` امن): `name`، `label`، `:checked`، `hint` |
| `x-core::form.radio` | گروه دکمه‌های رادیویی: `name`، `label`، `:options`، `:selected`، `:inline` |

### مثال آماده: فیلدهای پایه، سلکت پیشرفته، رادیو و سوییچ

```blade
<div class="row g-3">
  <div class="col-md-6">
    <x-core::form.input name="name" label="نام و نام خانوادگی" icon="bi-person" :value="$user->name" :required="true" />
  </div>
  <div class="col-md-6">
    <x-core::form.input name="email" type="email" label="ایمیل" icon="bi-envelope" :ltr="true" :value="$user->email" />
  </div>
  <div class="col-md-6">
    <x-core::form.select
      name="category_id"
      label="دسته‌بندی"
      :options="$categories"
      :selected="$post->category_id"
      placeholder="انتخاب کنید..."
      :enhanced="true"
      :searchable="true"
    />
  </div>
  <div class="col-md-6">
    <x-core::form.radio
      name="visibility"
      label="سطح دسترسی"
      :options="['public' => 'عمومی', 'private' => 'خصوصی']"
      :selected="$item->visibility ?? 'public'"
      :inline="true"
    />
  </div>
  <div class="col-12">
    <x-core::form.switch name="is_featured" label="نمایش در بخش ویژه صفحه اصلی" :checked="(bool) $item->is_featured" />
  </div>
</div>
```

---

## ۳. ویجت‌های پیشرفته فرم (`rich-text`, `slug`, `tags`, `date-picker`, `icon-picker`, `repeater`)

### الف) ادیتور متن پیشرفته (`x-core::form.rich-text`)
متصل به `SunEditor` با پشتیبانی RTL/LTR و دو دکمه اختصاصی درج تصویر و درج رسانه (ویدیو/صوت/آپارات/یوتیوب/PDF) از فایل منیجر:

```blade
<x-core::form.rich-text
  name="content[fa]"
  label="محتوای کامل"
  :value="$post->getTranslation('content', 'fa', false)"
  dir="rtl"
  :height="340"
/>
```

### ب) تولید خودکار نامک (`x-core::form.slug`)
با اتصال به فیلد عنوان (`source`)، هنگام تایپ عنوان، نامک تمیز (فارسی/انگلیسی) می‌سازد و دکمه بازتولید هم دارد:

```blade
<x-core::form.input id="post_title_fa" name="title[fa]" label="عنوان مقاله" :value="$post->getTranslation('title', 'fa', false)" />

<x-core::form.slug
  name="slug"
  label="نامک (URL)"
  :value="$post->slug"
  source="#post_title_fa"
  prefix="/blog/"
/>
```

### ج) برچسب‌ها / تگ‌ها (`x-core::form.tags`)
با زدن `Enter` یا کاما تگ به صورت چیپ اضافه می‌شود و مقدار جداشده با کاما در input مخفی ارسال می‌گردد:

```blade
<x-core::form.tags
  name="tags"
  label="برچسب‌های مقاله"
  :value="$post->tags"
/>
```

### د) انتخابگر تاریخ هوشمند (`x-core::form.date-picker`)
به‌صورت خودکار بر اساس تنظیم تقویم زبان (`Panel::calendarForLocale()`) در فارسی **تقویم شمسی (جلالی)** و در انگلیسی **تقویم میلادی** نمایش می‌دهد و همیشه فرمت استاندارد ISO (`Y-m-d` یا `Y-m-d H:i:00`) به سرور ارسال می‌کند:

```blade
{{-- فقط تاریخ (مناسب تاریخ تکمیل پروژه یا انقضای آگهی) --}}
<x-core::form.date-picker name="completed_at" label="تاریخ تکمیل" :value="$project->completed_at" />

{{-- تاریخ و ساعت (مناسب زمان انتشار مقاله) --}}
<x-core::form.date-picker name="published_at" mode="datetime" label="تاریخ انتشار" :value="$post->published_at" />
```

### هـ) انتخابگر آیکون (`x-core::form.icon-picker`)
پنجره جستجو و انتخاب از بین آیکون‌های Bootstrap Icons (`bi-*`):

```blade
<x-core::form.icon-picker
  name="icon"
  label="آیکون خدمت"
  :value="$service->icon"
/>
```

### و) فیلد تکرارشونده پویا (`x-core::form.repeater`)
برای لیست ویژگی‌ها، لینک‌ها یا مشخصات فنی با قابلیت افزودن، حذف و جابه‌جایی بالا/پایین:

```blade
<x-core::form.repeater name="features" label="ویژگی‌های خدمت" :items="$service->features ?? []">
  <x-slot:item>
    <div class="row g-2">
      <div class="col-md-5">
        <input type="text" name="features[__INDEX__][title]" class="form-control form-control-sm" placeholder="عنوان ویژگی" />
      </div>
      <div class="col-md-7">
        <input type="text" name="features[__INDEX__][value]" class="form-control form-control-sm" placeholder="مقدار / توضیح" />
      </div>
    </div>
  </x-slot:item>
</x-core::form.repeater>
```

### ز) الگوی استاندارد فرم چندزبانه (`x-core::form.locale-switcher`)
در حالت تک‌زبانه، سوییچر به‌صورت خودکار مخفی می‌شود و در حالت چندزبانه با کلیک روی پرچم زبان، تمام فیلدهای دارای `data-locale-scope` هم‌زمان تغییر زبان می‌دهند:

```blade
@php
  $contentLocales = \Gamino\Panel\Support\Panel::contentLocales();
  $defaultLocale = (string) array_key_first($contentLocales);
  $scope = 'post-form';
@endphp

<x-core::ui.page-header title="مقاله جدید">
  <x-slot:actions>
    <x-core::form.locale-switcher :scope="$scope" :locales="$contentLocales" />
  </x-slot:actions>
</x-core::ui.page-header>

@foreach ($contentLocales as $localeCode => $localeMeta)
  @php $isDefault = $localeCode === $defaultLocale; @endphp
  <div data-locale-scope="{{ $scope }}" data-locale-pane="{{ $localeCode }}" @class(['d-none' => ! $isDefault])>
    <x-core::form.input
      :name="'title['.$localeCode.']'"
      :label="'عنوان ('.$localeMeta['code'].')'"
      :value="$post->getTranslation('title', $localeCode, false)"
      :ltr="($localeMeta['dir'] ?? 'rtl') === 'ltr'"
      :required="$isDefault"
    />
  </div>
@endforeach
```

---

## ۴. اعلان‌های شناور (Toastr)

### ارسال از کنترلر لاراول
```php
return back()->with('success', 'تغییرات با موفقیت ذخیره شد.');
return back()->with('error', 'خطایی در انجام عملیات رخ داد.');
return back()->with('warning', 'لطفاً اطلاعات را دوباره بررسی کنید.');
return back()->with('info', 'لینک موقت ایجاد شد.');
```

### فراخوانی مستقیم در جاوااسکریپت
```js
window.GaminoApp.toast('فایل با موفقیت حذف شد.', 'success');
window.GaminoApp.toast('خطا در برقراری ارتباط با سرور.', 'danger');
```
