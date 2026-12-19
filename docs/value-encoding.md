# انکد خودکار شناسه‌ها و مقادیر (Value & ID Encoding)

این سند معماری **Zero-Config** و نحوه استفاده از سیستم **انکد قطعی، امضادار و جداسازی‌شده بر اساس جدول** را در پنل (ماژول `Core`) توضیح می‌دهد.

---

## ۱. معماری امنیتی و نحوه کارکرد خودکار

وقتی `CORE_ENCODE_IDS=true` باشد، کل سیستم به صورت **خودکار** و بدون نیاز به کد اضافه در `FormRequest`ها عمل می‌کند:

- **فرمت توکن (خالص و بدون پیشوند):** ترکیب `"{table_name}\0{id}"` با الگوریتم **SIV (`AES-256-CTR` + `HMAC-SHA256`)** رمزنگاری و امضا می‌شود و به صورت `Base64URL` خالص (مثلاً `2v245UJEJnRKgTOuvpQ3Qx5vaQBk_Yo`) خروجی داده می‌شود:
  - **قطعی (Deterministic):** هر مقدار در یک جدول مشخص همیشه خروجی یکسان می‌دهد (سازگاری کامل با `selected`، `checked`، `old()`، فیلترهای GET و بوکمارک).
  - **جداسازی بر اساس جدول (Context Isolation):** خروجی `User#5` (`users|5`) با `MediaFolder#5` (`media_folders|5`) کاملاً متفاوت است.
  - **غیرقابل دستکاری (Tamper-proof):** تغییر حتی یک کاراکتر باعث شکست احراز اصالت HMAC می‌شود.
- **دیکد خودکار سراسری (`DecodeEncodedInputs` Middleware):**
  - روی گروه‌های `web` و `api` به صورت سراسری ثبت شده است.
  - هر ورودی (فرم، کوئری‌استرینگ، JSON، آرایه تو در تو و لیست‌های جداشده با کاما) که توکن معتبر امضادار باشد، قبل از رسیدن به Controller و Validation خودکار دیکد می‌شود و `context` (نام جدول) آن روی Request ثبت می‌گردد.
- **بررسی خودکار Strict و Cross-Context (`CoreValidator`):**
  - روی هر فیلد دارای قاعده `exists:table,id` (یا `Rule::exists(...)`) به صورت خودکار بررسی می‌شود:
    - ارسال ID خام (`5`) ← **خطای 422**
    - ارسال توکن یک جدول دیگر (مثلاً توکن `users` در فیلد `folder_id` با جدول `media_folders`) ← **خطای 422**
    - ارسال توکن معتبر همان جدول ← دیکدشده به عنوان `int` وارد دیتابیس و Controller می‌شود.
- **سازگاری خودکار با `@validateRequest`:**
  - `RequestValidationSchema` خودکار فیلدهای دارای `exists:...,id` را شناسایی کرده و هنگام فعال بودن انکد، قانون عددی سمت کلاینت (`integer`/`numeric`) را به سرور واگذار می‌کند تا JS خطای کاذب ندهد.

> **نکته امنیتی:** انکد کردن شناسه‌ها یک لایه دفاعی تکمیلی در برابر ID Enumeration است و جایگزین Authorization (Policy / Permission) نیست.

---

## ۲. تنظیمات (فقط در سطح توسعه‌دهنده)

در فایل `.env` و `Modules/Core/config/config.php`:

```env
# فعال/غیرفعال کردن سراسری سیستم انکد
CORE_ENCODE_IDS=true

# کلید اختصاصی (اختیاری - در صورت خالی بودن به صورت امن از APP_KEY مشتق می‌شود)
CORE_ENCODE_KEY=

# پیشوند اختیاری برای توکن‌ها (پیش‌فرض خالی است)
CORE_ENCODE_PREFIX=
```

- وقتی `CORE_ENCODE_IDS=false` باشد، کل پنل به صورت عادی با ID خام کار می‌کند.
- **هشدار پروداکشن:** پس از استقرار در محیط واقعی، `CORE_ENCODE_KEY` (یا `APP_KEY`) را بدون دلیل تغییر ندهید، چون لینک‌های ذخیره‌شده قبلی 404 می‌شوند.

---

## ۳. مدل‌ها، URLها و DataTable (`BaseModel`)

برای مدل‌های جدید فقط کافی است به جای `Model` از `Modules\Core\Models\BaseModel` ارث ببرید (و برای مدل‌هایی مثل `User` که از `Authenticatable` ارث می‌برند، Trait `HasEncodedId` را اضافه کنید):

```php
use Modules\Core\Models\BaseModel;

class Article extends BaseModel
{
    // ...
}
```

قابلیت‌هایی که **خودکار** فعال می‌شوند:
1. **Route Model Binding امن:** `route('articles.edit', $article)` خودکار با توکن جدول `articles` ساخته می‌شود. ارسال ID خام (`/articles/5/edit`) یا توکن مدل دیگر مستقیماً **404** برمی‌گرداند.
2. **چک‌باکس‌های DataTable Bulk Actions:** `DataTable::getRecordKey()` خودکار شناسه انکدشده برمی‌گرداند. در کنترلر `bulkDestroy` فقط یک خط می‌نویسید: `$ids = $request->encodedIds('ids', User::class);`.
3. **کوئری مستقیم به `SelectOptions`:**
   ```php
   $folders = MediaFolder::query()->orderBy('name')->toSelectOptions('name');
   ```

---

## ۴. کامپوننت‌های Blade و استثنا کردن دستی (`:encode="false"`)

وقتی `CORE_ENCODE_IDS=true` است، کامپوننت‌های فرم (`select`، `radio`، `checkbox`، `media::picker`) به صورت **هوشمند و خودکار** عمل می‌کنند:

### الف) رفتار خودکار (صفر خط کد اضافه در Blade)
- **گزینه‌های مدل (`toSelectOptions()`):** با context دقیق نام جدول (`media_folders`) انکد می‌شوند و `:selected="$model->folder_id"` در صفحه ویرایش و `old()` خودکار تطبیق می‌خورند.
- **آرایه‌های ساده با کلید عددی** (مثل `$folders->pluck('name', 'id')`): کلیدهای عددی خودکار انکد می‌شوند.
- **آرایه‌های ثابت با کلید متنی** (مثل `['asc' => 'صعودی', 'desc' => 'نزولی']` یا `['public' => 'عمومی']`): خودکار عادی می‌مانند.
- **چک‌باکس گروهی (`name="folders[]"` با مقدار عددی):** خودکار انکد می‌شود؛ اما سوییچ/چک‌باکس بولی تکی (`name="is_active" value="1"`) عادی می‌ماند.

### ب) خروج دستی یک کامپوننت از حالت انکد (یا اجبار به انکد)
هرجا خواستید یک کامپوننت خاص انکد **نشود** (مثلاً تعداد ردیف در صفحه `10/25/50` یا اولویت عددی ثابت)، فقط `:encode="false"` بگذارید:

```blade
{{-- خاموش کردن دستی انکد برای یک سلکت خاص --}}
<x-core::form.select
    name="per_page"
    :options="[10 => '10', 25 => '25', 50 => '50']"
    :selected="$perPage"
    :encode="false"
/>

{{-- خاموش کردن دستی روی رادیوباتن --}}
<x-core::form.radio
    name="priority"
    :options="[1 => 'کم', 2 => 'متوسط', 3 => 'زیاد']"
    :selected="$task->priority"
    :encode="false"
/>

{{-- خاموش کردن دستی روی چک‌باکس گروهی --}}
<x-core::form.checkbox
    name="flags[]"
    :value="10"
    :encode="false"
/>

{{-- روشن کردن دستی انکد روی کلیدهای متنی --}}
<x-core::form.select
    name="secret_type"
    :options="['a' => 'نوع اول', 'b' => 'نوع دوم']"
    :encode="true"
/>
```

---

## ۵. `FormRequest`ها (صفر کد اضافه)

در `FormRequest`ها هیچ Trait یا لیست فیلدی لازم نیست؛ فقط قوانین استاندارد لاراول را بنویسید:

```php
public function rules(): array
{
    return [
        'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
        'sort_order' => ['nullable', 'integer'], // بدون exists -> عدد خام عادی قبول می‌شود
    ];
}
```

- اگر در کنترلر بدون `FormRequest` (مثلاً فیلتر GET مثل `?folder_id=...`) یک ID می‌خوانید، فقط همین یک خط را جایگزین `$request->integer('folder_id')` کنید (اگر خالی باشد `null` برمی‌گرداند، اگر معتبر باشد `int`، و اگر ID خام یا نامعتبر باشد خودکار `404` می‌دهد):
  ```php
  $folderId = $request->encodedId('folder_id', MediaFolder::class);
  ```

---

## ۶. ساخت گزینه‌ها برای کوئری‌ها، Enumها و AJAX (`SelectOptions`)

```php
// کوئری با data-code برای شرط‌های JS
$types = CustomerType::query()
    ->where('active', true)
    ->toSelectOptions(fn (CustomerType $item): array => [
        'label' => $item->title,
        'en' => $item->title_en,
        'code' => $item->slug, // تبدیل به data-code در HTML
    ]);

// Enum (پیش‌فرض عادی؛ با encode: true انکد می‌شود)
$itemTypes = MenuItemType::toSelectOptions();
$encodedTypes = MenuItemType::toSelectOptions(encode: true);

// خروجی JSON برای AJAX Dropdown
return response()->json(['options' => $types->toJsonOptions()]);
```

---

## ۷. استاندارد نوشتن Eventهای JavaScript

برای شرط گذاشتن روی گزینه انتخاب‌شده، به جای چک کردن `value` (که هنگام انکد تغییر می‌کند) از `data-code` استفاده کنید:

```js
document.getElementById('customerTypeSelect')?.addEventListener('change', (event) => {
    const selectedOption = event.target.selectedOptions[0];
    const isCompany = selectedOption?.dataset.code === 'company';

    document.getElementById('companyFields')?.classList.toggle('d-none', !isCompany);
});
```

برای Dropdownهای وابسته با AJAX (مثلاً استان ← شهر)، JS فقط همان `select.value` را به سرور می‌فرستد؛ سرور با Route Model Binding دیکد می‌کند و شهرها را با `$cities->toJsonOptions()` برمی‌گرداند.

---

## ۸. فایل‌های کلیدی پیاده‌سازی‌شده

- تنظیمات: `Modules/Core/config/config.php` و `.env.example`
- سرویس و Facade: `Modules/Core/app/Services/ValueCodec.php` و `Modules/Core/app/Facades/ValueCodec.php`
- Middleware سراسری: `Modules/Core/app/Http/Middleware/DecodeEncodedInputs.php`
- اعتبارسنجی Strict + Context و کلاینت: `Modules/Core/app/Validation/CoreValidator.php` و `Modules/Core/app/Validation/RequestValidationSchema.php`
- مدل پایه و Traitها: `Modules/Core/app/Models/BaseModel.php`، `Modules/Core/app/Traits/HasEncodedId.php` و `Modules/Core/app/Traits/HasSelectOptions.php`
- کلاس گزینه‌ها: `Modules/Core/app/Support/SelectOptions.php`
- کامپوننت‌های Blade: `select.blade.php`، `radio.blade.php`، `checkbox.blade.php` و `picker.blade.php`
- تست‌ها: `tests/Feature/ValueEncodingTest.php`
