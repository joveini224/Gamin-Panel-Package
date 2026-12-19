# کامپوننت درختی کشیدن و رها کردن (`<x-core::ui.nested-tree>`)

کامپوننت `<x-core::ui.nested-tree>` یک ابزار عمومی و آماده در ماژول `Core` است که برای ساخت هر نوع ساختار درختی با قابلیت **Drag & Drop** (مانند منوساز، دسته‌بندی‌های چندسطحی، ساختار صفحات یا دپارتمان‌ها) طراحی شده است.

---

## ۱. استفاده پایه در Blade

```blade
<x-core::ui.nested-tree
  id="categoriesTree"
  :items="$treeItems"
  :save-url="route('categories.reorder')"
  save-method="PUT"
  :max-depth="4"
  empty-title="هنوز دسته‌بندی ایجاد نشده است"
  empty-subtitle="اولین دسته‌بندی را اضافه کنید و با کشیدن و رها کردن مرتب نمایید."
/>
```

### ساختار استاندارد هر آیتم در `$treeItems`

هر گره می‌تواند یک آرایه یا مدلی با متد `toTreeArray()` باشد:

```php
[
    'id' => 1,
    'title' => 'مقالات آموزشی',
    'subtitle' => '/articles',       // اختیاری (یا کلید url)
    'icon' => 'bi-folder',           // اختیاری (Bootstrap Icon)
    'badge' => 'لینک مستقیم',        // اختیاری
    'badge_variant' => 'primary',    // primary | secondary | success | info | warning | danger
    'is_active' => true,             // اختیاری (در حالت false برچسب «غیرفعال» نمایش داده می‌شود)
    'children' => [
        // آرایه‌ای از فرزندان با همین ساختار
    ],
]
```

---

## ۲. جدول ویژگی‌های (Props) کامپوننت

| ویژگی | پیش‌فرض | توضیح |
|---|---|---|
| `id` | خودکار | شناسه یکتای DOM برای دسترسی از طریق `window.NestedTree.getInstance('#id')` |
| `items` | `[]` | آرایه یا Collection درختی از گره‌ها |
| `save-url` | `null` | آدرس Endpoint برای ذخیره ساختار جدید پس از کلیک روی «ذخیره چیدمان» |
| `save-method` | `'PUT'` | متد HTTP ارسالی به `save-url` |
| `max-depth` | `4` | حداکثر عمق مجاز تو در تو (`0` به معنی نامحدود) |
| `auto-save` | `false` | در صورت `true` بودن، بلافاصله پس از هر رها کردن ذخیره انجام می‌شود |
| `editable` | `true` | نمایش دکمه ویرایش روی هر کارت (رویداد `nested-tree:edit` را ارسال می‌کند) |
| `deletable` | `true` | نمایش دکمه حذف روی هر کارت (رویداد `nested-tree:delete` را ارسال می‌کند) |
| `collapsible` | `true` | نمایش دکمه‌های باز/بستن زیرمجموعه‌ها و نوار «باز کردن همه / بستن همه» |
| `show-indent-buttons` | `true` | نمایش دکمه‌های سریع تبدیل به زیرمجموعه (Indent) و انتقال به سطح بالاتر (Outdent) |

---

## ۳. فرمت داده‌ی ارسالی به بک‌اند (`save-url`)

هنگام ذخیره چیدمان، درخواست JSON با ساختار تخت و استاندارد زیر به `save-url` ارسال می‌شود:

```json
{
  "items": [
    { "id": 1, "parent_id": null, "sort_order": 0 },
    { "id": 2, "parent_id": 1, "sort_order": 0 },
    { "id": 3, "parent_id": 1, "sort_order": 1 }
  ]
}
```

### نمونه کامل کنترلر ذخیره چیدمان (آماده کپی)

```php
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

public function reorder(Request $request): JsonResponse
{
    $validated = $request->validate([
        'items' => ['required', 'array'],
        'items.*.id' => ['required', 'integer', 'exists:categories,id'],
        'items.*.parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        'items.*.sort_order' => ['required', 'integer', 'min:0'],
    ]);

    DB::transaction(function () use ($validated): void {
        foreach ($validated['items'] as $row) {
            Category::whereKey($row['id'])->update([
                'parent_id' => $row['parent_id'],
                'sort_order' => $row['sort_order'],
            ]);
        }
    });

    return response()->json(['message' => 'چیدمان با موفقیت ذخیره شد.']);
}
```

---

## ۴. رویدادها و API جاوااسکریپت (`window.NestedTree`)

برای اتصال مودال ویرایش، حذف یا افزودن زنده آیتم جدید بدون رفرش صفحه:

```javascript
const treeEl = document.getElementById('categoriesTree');
const tree = window.NestedTree.getInstance(treeEl);

// افزودن گره جدید به ریشه (یا زیر والد مشخص)
tree.addNode({ id: 9, title: 'جدید', subtitle: '/new' });

// بروزرسانی گره موجود
tree.updateNode(9, { title: 'عنوان ویرایش‌شده' });

// حذف گره از درخت
tree.removeNode(9);

// گوش دادن به کلیک روی دکمه ویرایش و حذف
treeEl.addEventListener('nested-tree:edit', (e) => {
  console.log('Edit node:', e.detail.id, e.detail.node);
});

treeEl.addEventListener('nested-tree:delete', (e) => {
  console.log('Delete node:', e.detail.id, e.detail.node);
});
```
