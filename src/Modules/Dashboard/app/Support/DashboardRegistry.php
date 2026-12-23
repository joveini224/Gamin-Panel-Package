<?php

namespace Gamino\Panel\Modules\Dashboard\Support;

class DashboardRegistry
{
    /** @var array<string, DashboardStat> */
    protected array $stats = [];

    /** @var array<string, DashboardWidget> */
    protected array $widgets = [];

    public function addStat(DashboardStat $stat): self
    {
        $this->stats[$stat->key] = $stat;

        return $this;
    }

    public function addWidget(DashboardWidget $widget): self
    {
        $this->widgets[$widget->key] = $widget;

        return $this;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function stats(): array
    {
        $items = $this->stats;
        uasort($items, static fn (DashboardStat $a, DashboardStat $b): int => $a->order <=> $b->order);

        $resolved = [];
        foreach ($items as $stat) {
            $data = $stat->resolve();
            if ($data !== null) {
                $resolved[] = $data;
            }
        }

        return $resolved;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function widgets(): array
    {
        $items = $this->widgets;
        uasort($items, static fn (DashboardWidget $a, DashboardWidget $b): int => $a->order <=> $b->order);

        $resolved = [];
        foreach ($items as $widget) {
            $data = $widget->resolve();
            if ($data !== null) {
                $resolved[] = $data;
            }
        }

        return $resolved;
    }
}
