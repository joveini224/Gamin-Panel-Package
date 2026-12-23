# سئو تکنیکال، نقشه سایت (Sitemap) و Schema

پکیج **`gamino/panel`** زیرساخت کامل سئوی داخلی و تکنیکال (Meta Tags، OpenGraph، Canonical، `sitemap.xml`، `robots.txt` و JSON-LD Schema) را به‌صورت یکپارچه در اختیار ماژول‌ها و فرانت‌اند قرار می‌دهد.

![زیرساخت یکپارچه سئو](/vendor/gamino-panel/docs/seo-architecture.svg)

---

## ۱. مثال کامل از مدل تا فرانت‌اند (`HasSeo` + `SchemaBuilder`)

### گام ۱ — افزودن Trait `HasSeo` به مدل (`Modules/Blog/app/Models/Post.php`)

```php
use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Modules\Core\Traits\HasSeo;

class Post extends BaseModel
{
    use HasSeo;
}
```

### گام ۲ — قرار دادن باکس سئو در فرم پنل مدیریت

```blade
<x-core::form.seo-fields :model="$post" :scope="$scope" />
```

### گام ۳ — ذخیره سئو در کنترلر پنل (`store` و `update`)

```php
if ($request->has('seo')) {
    $post->syncSeo((array) $request->input('seo', []));
}
```

### گام ۴ — ترکیب متاتگ‌ها و Schema در کنترلر فرانت‌اند

```php
use Gamino\Panel\Modules\Core\Support\SchemaBuilder;

public function blogShow(string $slug, PostService $posts): View
{
    $post = $posts->findPublishedBySlug($slug) ?? abort(404);

    $seo = $post->seoData();
    $seo['schema'] = SchemaBuilder::article([
        'headline' => (string) $post->title,
        'description' => (string) ($post->excerpt ?? ''),
        'url' => route('site.blog.show', $post->slug),
        'image' => $post->featuredImage?->url('large'),
        'author' => $post->author?->name,
        'published_at' => $post->published_at?->toIso8601String(),
        'updated_at' => $post->updated_at?->toIso8601String(),
    ]);

    return view('blog.show', compact('post', 'seo'));
}
```

### گام ۵ — رندر خودکار داخل تگ `<head>` در لایه سایت

```blade
<head>
    <meta charset="UTF-8" />
    <x-core::seo.meta-tags :seo="$seo ?? []" />
</head>
```

---

## ۲. نقشه سایت خودکار (`SitemapRegistry` و `/sitemap.xml`)

روت `GET /sitemap.xml` به‌صورت خودکار توسط پکیج سرو می‌شود. هر ماژول URLهای منتشرشده خود را در `ServiceProvider::boot()` ثبت می‌کند:

```php
use Gamino\Panel\Modules\Core\Support\SitemapRegistry;
use Illuminate\Support\Facades\Route;
use Modules\Services\Models\Service;

if ($this->app->bound(SitemapRegistry::class)) {
    $this->app->make(SitemapRegistry::class)->addProvider('services', static function (): array {
        if (! Route::has('site.services.show')) {
            return [];
        }

        return Service::query()->published()->get(['slug', 'updated_at'])
            ->map(static fn (Service $service): array => [
                'loc' => route('site.services.show', $service->slug),
                'lastmod' => $service->updated_at,
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ])->all();
    });
}
```

### نمونه خروجی تولیدشده در `/sitemap.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://example.com/services/web-development</loc>
    <lastmod>2026-12-23T08:00:00+03:30</lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.8</priority>
  </url>
</urlset>
```

---

## ۳. مدیریت `robots.txt`

روت `GET /robots.txt` محتوای خود را از فیلد **تنظیمات عمومی ← سئو و اسکریپت‌ها ← `robots.txt`** (`seo.robots_txt`) می‌خواند. اگر خالی باشد، به‌طور خودکار این خروجی را برمی‌گرداند:

```text
User-agent: *
Allow: /
Sitemap: https://example.com/sitemap.xml
```

---

## ۴. راهنمای کامل انواع Schema (JSON-LD) در فرانت‌اند

کامپوننت `<x-core::seo.meta-tags :seo="$seo" />` هر آرایه‌ای که داخل کلید `$seo['schema']` قرار دهید را به‌صورت خودکار به تگ استاندارد `<script type="application/ld+json">` تبدیل می‌کند.

### الف) اسکیماهای آماده داخل کلاس `SchemaBuilder` پکیج

| متد | نوع Schema | کاربرد اصلی | مرجع رسمی |
|---|---|---|---|
| `SchemaBuilder::organization()` | `Organization` | معرفی شرکت، لوگو، تلفن، ایمیل و شبکه‌های اجتماعی (صفحه اصلی) | [schema.org/Organization](https://schema.org/Organization) |
| `SchemaBuilder::article(...)` | `Article` | مقالات و اخبار وبلاگ (نویسنده، تاریخ انتشار، تصویر) | [schema.org/Article](https://schema.org/Article) |
| `SchemaBuilder::faqPage(...)` | `FAQPage` | سوالات متداول (نمایش سوال و پاسخ در نتایج گوگل) | [schema.org/FAQPage](https://schema.org/FAQPage) |
| `SchemaBuilder::breadcrumb(...)` | `BreadcrumbList` | نمایش مسیر صفحه در نتایج جستجو | [schema.org/BreadcrumbList](https://schema.org/BreadcrumbList) |

```php
use Gamino\Panel\Modules\Core\Support\SchemaBuilder;

// ۱. اسکیما سازمان (اطلاعات را خودکار از Settings می‌خواند)
$orgSchema = SchemaBuilder::organization([
    'logo' => asset('images/logo.png'),
]);

// ۲. اسکیما صفحه سوالات متداول (FAQPage)
$faqSchema = SchemaBuilder::faqPage(
    $faqs->map(fn ($faq): array => [
        'question' => (string) $faq->title,
        'answer' => strip_tags((string) $faq->body),
    ])
);

// ۳. اسکیما مسیر راهنما (BreadcrumbList)
$breadcrumbSchema = SchemaBuilder::breadcrumb([
    ['name' => 'صفحه اصلی', 'url' => url('/')],
    ['name' => 'خدمات', 'url' => route('site.services')],
    ['name' => (string) $service->title, 'url' => route('site.services.show', $service->slug)],
]);
```

---

### ب) سایر اسکیماهای پرکاربرد (قابل ارسال مستقیم در `$seo['schema']`)

هر نوع اسکیمای استاندارد دیگری را می‌توانید به‌صورت یک آرایه PHP در `$seo['schema']` قرار دهید:

#### ۱. `WebSite` + باکس جستجوی گوگل (`SearchAction`) — مناسب صفحه اصلی
مرجع: [schema.org/WebSite](https://schema.org/WebSite)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => Settings::get('general.site_name'),
    'url' => url('/'),
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => url('/search?q={search_term_string}'),
        'query-input' => 'required name=search_term_string',
    ],
];
```

#### ۲. `LocalBusiness` — مناسب صفحه تماس با ما و شعب شرکت
مرجع: [schema.org/LocalBusiness](https://schema.org/LocalBusiness)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    'name' => Settings::get('general.site_name'),
    'url' => url('/'),
    'telephone' => Settings::get('contact.phone'),
    'email' => Settings::get('contact.email'),
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => Settings::get('contact.address'),
        'addressLocality' => 'Tehran',
        'addressCountry' => 'IR',
    ],
    'openingHours' => 'Sa-We 09:00-18:00',
];
```

#### ۳. `Service` — مناسب صفحه جزئیات خدمات شرکت
مرجع: [schema.org/Service](https://schema.org/Service)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => (string) $service->title,
    'description' => (string) $service->summary,
    'url' => route('site.services.show', $service->slug),
    'provider' => [
        '@type' => 'Organization',
        'name' => Settings::get('general.site_name'),
        'url' => url('/'),
    ],
];
```

#### ۴. `JobPosting` — مناسب صفحه فرصت‌های شغلی (`Careers` / Google Jobs)
مرجع: [schema.org/JobPosting](https://schema.org/JobPosting)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'JobPosting',
    'title' => (string) $job->title,
    'description' => strip_tags((string) $job->description),
    'datePosted' => $job->published_at?->toDateString(),
    'validThrough' => $job->expires_at?->toDateString(),
    'employmentType' => strtoupper($job->employment_type),
    'hiringOrganization' => [
        '@type' => 'Organization',
        'name' => Settings::get('general.site_name'),
        'sameAs' => url('/'),
    ],
    'jobLocation' => [
        '@type' => 'Place',
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => $job->location ?: 'Tehran',
            'addressCountry' => 'IR',
        ],
    ],
];
```

#### ۵. `Product` + `Offer` + `AggregateRating` — مناسب صفحات محصول یا بسته‌های قیمتی
مرجع: [schema.org/Product](https://schema.org/Product)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => 'بسته طراحی سایت سازمانی',
    'image' => $product->featuredImage?->url('large'),
    'description' => 'پلتفرم اختصاصی چندزبانه با پنل مدیریت کامل',
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'IRR',
        'price' => '150000000',
        'availability' => 'https://schema.org/InStock',
    ],
    'aggregateRating' => [
        '@type' => 'AggregateRating',
        'ratingValue' => '4.9',
        'reviewCount' => '42',
    ],
];
```

#### ۶. `VideoObject` — مناسب صفحات دارای ویدیو معرفی یا آموزشی
مرجع: [schema.org/VideoObject](https://schema.org/VideoObject)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'VideoObject',
    'name' => 'ویدیو معرفی شرکت گامی نو',
    'description' => 'آشنایی با خدمات مهندسی نرم‌افزار و تیم فنی',
    'thumbnailUrl' => [asset('images/video-cover.jpg')],
    'uploadDate' => '2026-12-23T09:00:00+03:30',
    'contentUrl' => 'https://example.com/videos/intro.mp4',
];
```

#### ۷. `AboutPage` و `ContactPage` — مناسب صفحات درباره ما و تماس با ما
مرجع: [schema.org/AboutPage](https://schema.org/AboutPage) · [schema.org/ContactPage](https://schema.org/ContactPage)

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage', // یا AboutPage
    'name' => 'تماس با ما',
    'url' => route('site.contact'),
];
```

---

### ج) ترکیب هم‌زمان چند Schema در یک صفحه (`@graph`)

وقتی می‌خواهید در یک صفحه هم‌زمان چند اسکیما (مثلاً `Organization` + `WebSite` + `FAQPage`) ارسال کنید، از `@graph` استفاده کنید:

```php
$seo['schema'] = [
    '@context' => 'https://schema.org',
    '@graph' => [
        SchemaBuilder::organization(),
        SchemaBuilder::breadcrumb([
            ['name' => 'خانه', 'url' => url('/')],
            ['name' => 'سوالات متداول', 'url' => url('/faq')],
        ]),
        SchemaBuilder::faqPage($faqItems),
    ],
];
```

---

### د) مراجع رسمی و ابزارهای تست Schema برای توسعه‌دهندگان

* **فهرست کامل تمام انواع Schema:** [schema.org/docs/full.html](https://schema.org/docs/full.html)
* **گالری اسکیماهای پشتیبانی‌شده در نتایج گوگل (Google Search Gallery):** [developers.google.com/search/docs/appearance/structured-data/search-gallery](https://developers.google.com/search/docs/appearance/structured-data/search-gallery)
* **ابزار رسمی تست Rich Results گوگل:** [search.google.com/test/rich-results](https://search.google.com/test/rich-results)
* **ابزار اعتبارسنجی استاندارد JSON-LD:** [validator.schema.org](https://validator.schema.org/)
