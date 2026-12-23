<?php

namespace Gamino\Panel\Modules\Settings\Support;

class SettingsRegistry
{
    /** @var array<string, SettingTab> */
    protected array $tabs = [];

    public function registerTab(SettingTab $tab): static
    {
        $this->tabs[$tab->key] = $tab;

        return $this;
    }

    public function addField(string $tabKey, SettingField $field): static
    {
        if (isset($this->tabs[$tabKey])) {
            $this->tabs[$tabKey]->addField($field);
        }

        return $this;
    }

    public function getTab(string $key): ?SettingTab
    {
        return $this->tabs[$key] ?? null;
    }

    /**
     * @return array<string, SettingTab>
     */
    public function tabs(): array
    {
        $tabs = $this->tabs;

        uasort($tabs, static fn (SettingTab $a, SettingTab $b): int => $a->order <=> $b->order);

        return $tabs;
    }

    public function firstTabKey(): ?string
    {
        $tabs = $this->tabs();

        return array_key_first($tabs);
    }

    public function findField(string $group, string $key): ?SettingField
    {
        $tab = $this->getTab($group);
        if ($tab === null) {
            return null;
        }

        foreach ($tab->fields as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }
}
