<?php

namespace Gamino\Panel\Modules\Core\Support;

use Gamino\Panel\Modules\Settings\Services\SettingsService;

class SchemaBuilder
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function organization(array $overrides = []): array
    {
        $settings = app()->bound(SettingsService::class) ? app(SettingsService::class) : null;

        $sameAs = array_values(array_filter([
            $settings?->get('social.instagram'),
            $settings?->get('social.linkedin'),
            $settings?->get('social.telegram'),
            $settings?->get('social.twitter'),
            $settings?->get('social.youtube'),
        ]));

        return array_filter(array_merge([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $settings?->get('general.site_name') ?: config('app.name'),
            'url' => url('/'),
            'telephone' => $settings?->get('contact.phone'),
            'email' => $settings?->get('contact.email'),
            'sameAs' => $sameAs !== [] ? $sameAs : null,
        ], $overrides), static fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  array{headline: string, description?: ?string, url: string, image?: ?string, author?: ?string, published_at?: ?string, updated_at?: ?string}  $data
     * @return array<string, mixed>
     */
    public static function article(array $data): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $data['headline'],
            'description' => $data['description'] ?? null,
            'mainEntityOfPage' => $data['url'],
            'image' => $data['image'] ?? null,
            'author' => ! empty($data['author']) ? ['@type' => 'Person', 'name' => $data['author']] : null,
            'datePublished' => $data['published_at'] ?? null,
            'dateModified' => $data['updated_at'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '');
    }

    /**
     * @param  iterable<int, array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    public static function faqPage(iterable $faqs): array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => (string) $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string) $faq['answer'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumb(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }
}
