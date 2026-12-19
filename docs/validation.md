# اعتبارسنجی یکپارچه (`@validateRequest`)

در این پنل، برای جلوگیری از دوباره‌نویسی قوانین اعتبارسنجی در فرانت‌اند و بک‌اند، توسعه‌دهنده **فقط کلاس `FormRequest` لاراول** را می‌نویسد و سیستم به‌صورت خودکار همان قواعد و پیام‌ها را در هر دو سمت اجرا می‌کند.

---

## معماری ترکیبی (Hybrid)

1. **لایه کلاینتی آنی (۰ میلی‌ثانیه):** قواعد متداول هنگام تایپ (`input`)، خروج از فیلد (`blur`) و ارسال فرم (`submit`) بدون درخواست شبکه بررسی می‌شوند و خطاها با آیکون اعتبارسنجی کنار متن پیام در زیر فیلد نمایش داده می‌شوند (بدون تداخل با آیکون‌های داخل فیلد مانند چشم نمایش رمز عبور).
2. **لایه سروری زنده (Laravel Precognition):** برای فیلدهایی که قاعده دیتابیسی یا سفارشی دارند (`unique`, `exists`, `current_password`, `Rule` سفارشی، Closure و `Password` پیشرفته)، موتور فرانت‌اند به‌صورت خودکار با هدر رسمی `Precognition: true` همان `FormRequest` را در سرور چک می‌کند؛ لاراول فقط همان فیلد را اعتبارسنجی کرده و **بدون اجرای بدنه کنترلر** پاسخ `204` یا `422` برمی‌گرداند.
3. **نشانگر خودکار فیلدهای الزامی (`*`):** برای هر فیلدی که در `FormRequest` دارای قاعده `required` باشد (و همچنین فیلد `*_confirmation` در قواعد `confirmed`)، به‌صورت خودکار یک ستاره قرمز (`*`) کنار لیبل آن نمایش داده می‌شود و نیازی به افزودن دستی ستاره در Blade نیست.

> **نکته:** میدلویر `HandlePrecognitiveRequests` به‌صورت سراسری روی گروه `web` در `bootstrap/app.php` فعال شده و نیازی به تنظیم اضافه روی Routeها نیست.

---

## مرحله ۱: نوشتن `FormRequest` استاندارد

```php
<?php

namespace Modules\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'وارد کردن نام الزامی است.',
            'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
        ];
    }
}
```

---

## مرحله ۲: اتصال به فرم در Blade (فقط یک خط!)

```blade
<form method="POST" action="{{ route('users.store') }}" @validateRequest(\Modules\Users\Http\Requests\StoreUserRequest::class)>
  @csrf

  <x-core::form.input name="name" label="نام" />
  <x-core::form.input name="email" type="email" label="ایمیل" :ltr="true" />
  <x-core::form.password name="password" label="رمز عبور" />
  <x-core::form.password name="password_confirmation" label="تکرار رمز عبور" />

  <x-core::ui.button type="submit" variant="primary" label="ثبت کاربر" />
</form>
```

---

## قواعد پشتیبانی‌شده

| دسته | قواعد | نحوه اجرا |
|---|---|---|
| پایه | `required`, `nullable`, `accepted`, `boolean` | آنی در کلاینت |
| نوع و فرمت | `string`, `numeric`, `integer`, `email`, `url`, `alpha`, `alpha_num`, `alpha_dash`, `regex` | آنی در کلاینت |
| اندازه و محدوده | `min`, `max`, `between`, `size`, `digits`, `digits_between` (متن، عدد و حجم فایل به کیلوبایت) | آنی در کلاینت |
| مقایسه و لیست | `confirmed`, `same`, `different`, `in`, `not_in` | آنی در کلاینت |
| فایل | `image`, `mimes`, `file` | آنی در کلاینت |
| دیتابیس و سفارشی | `unique`, `exists`, `current_password`, `required_if`, `Rule::*`, Closure, `Password` | خودکار با Laravel Precognition |

---

## تنظیمات اختیاری دایرکتیو `@validateRequest`

| آپشن | نوع | پیش‌فرض | توضیح و کاربرد |
|---|---|---|---|
| `showValid` | `bool` | `false` | نمایش استایل سبز معتبر (`.is-valid`) پس از صحیح بودن مقدار فیلد |
| `precognition` | `bool` | `true` | فعال/غیرفعال‌سازی چک زنده سمت سرور (Laravel Precognition) برای قواعد دیتابیسی مانند `unique` و `exists` |
| `validateOn` | `string` | `'live'` | زمان اجرای اعتبارسنجی: `'live'` (هنگام تایپ، خروج از فیلد و ارسال) یا `'submit'` (فقط هنگام کلیک روی دکمه ارسال فرم) |

```blade
{{-- نمایش استایل سبز پس از معتبر شدن فیلد --}}
<form method="POST" action="..." @validateRequest(StoreUserRequest::class, ['showValid' => true])>

{{-- غیرفعال‌سازی چک زنده Precognition (فقط چک کلاینت + اعتبارسنجی نهایی در سرور) --}}
<form method="POST" action="..." @validateRequest(StoreUserRequest::class, ['precognition' => false])>

{{-- اعتبارسنجی فقط هنگام ارسال فرم (بدون نمایش خطا حین تایپ) --}}
<form method="POST" action="..." @validateRequest(StoreUserRequest::class, ['validateOn' => 'submit'])>
```

---

## اولویت خواندن پیام‌های خطا (فایل ترجمه اصلی و ماژول‌ها)

سیستم اعتبارسنجی (هم در فرم‌های `@validateRequest` و هم در فیلترهای `DataTable`) پیام خطا را به ترتیب زیر پیدا می‌کند:

1. **پیام سفارشی همان `FormRequest::messages()` یا آرگومان دوم `Filter::rules([...], [...])`** *(مناسب پیام‌های اختصاصی هر ماژول)*
2. **فایل ترجمه اصلی لاراول:** `lang/{locale}/validation.php` (برای فارسی: `lang/fa/validation.php`)
3. **Fallback داخلی پنل:** `Modules/Core/lang/{locale}/validation.php`

> **نکته:** برای فیلترها یا فیلدهای اختصاصی یک ماژول نیازی به تغییر فایل اصلی `lang/fa/validation.php` نیست؛ کافی است عنوان فیلد را از فایل ترجمه همان ماژول بدهید (تا خودکار جایگزین `:attribute` شود) و در صورت نیاز پیام اختصاصی را در آرگومان دوم `rules()` یا متد `messages()` قرار دهید.

---

## فرم‌های داینامیک (AJAX / Modal)

اگر فرمی بعد از لود صفحه با AJAX یا داخل مودال به DOM اضافه شود، کافی است تابع زیر را فراخوانی کنید:

```js
window.RequestValidator.init(containerElement);
```
