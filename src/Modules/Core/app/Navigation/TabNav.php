<?php

namespace Gamino\Panel\Modules\Core\Navigation;

use Illuminate\Contracts\Auth\Authenticatable;

class TabNav
{
    /** @var array<int, TabItem> */
    protected array $items = [];

    public string $orientation = 'vertical';

    public string $sidebarCols = 'col-12 col-lg-3';

    public string $contentCols = 'col-12 col-lg-9';

    public bool $sticky = true;

    public ?string $title = null;

    public ?string $subtitle = null;

    public ?string $icon = null;

    /**
     * @param  array<int, TabItem>  $items
     */
    public function __construct(array $items = [])
    {
        $this->items = array_values($items);
        $this->orientation((string) config('panel.tabs.default_orientation', 'vertical'));
        $this->sticky = (bool) config('panel.tabs.sticky', true);
        $this->sidebarCols = (string) config('panel.tabs.sidebar_cols', 'col-12 col-lg-3');
        $this->contentCols = (string) config('panel.tabs.content_cols', 'col-12 col-lg-9');
    }

    /**
     * @param  array<int, TabItem>  $items
     */
    public static function make(array $items = []): self
    {
        return new self($items);
    }

    public function add(TabItem $item): self
    {
        $this->items[] = $item;

        return $this;
    }

    /**
     * @param  array<int, TabItem>  $items
     */
    public function items(array $items): self
    {
        $this->items = array_values($items);

        return $this;
    }

    public function orientation(string $orientation): self
    {
        $this->orientation = strtolower($orientation) === 'horizontal' ? 'horizontal' : 'vertical';

        return $this;
    }

    public function vertical(): self
    {
        return $this->orientation('vertical');
    }

    public function horizontal(): self
    {
        return $this->orientation('horizontal');
    }

    public function sidebarCols(string $cols): self
    {
        $this->sidebarCols = $cols;

        return $this;
    }

    public function contentCols(string $cols): self
    {
        $this->contentCols = $cols;

        return $this;
    }

    public function sticky(bool $sticky = true): self
    {
        $this->sticky = $sticky;

        return $this;
    }

    public function title(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function subtitle(?string $subtitle): self
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /**
     * Filter visible tabs for the given user and sort by order.
     *
     * @return array<int, TabItem>
     */
    public function resolve(?Authenticatable $user = null): array
    {
        $resolvedUser = $user ?? auth()->user();

        $visible = array_values(array_filter(
            $this->items,
            static fn (TabItem $item): bool => $item->isVisibleFor($resolvedUser),
        ));

        usort($visible, static fn (TabItem $a, TabItem $b): int => $a->order <=> $b->order);

        return $visible;
    }
}
