<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Config\Repository;

/**
 * Resolves normalized host-embedding shell visibility and optional view-hook configuration.
 */
final class ForumShellOptions
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    /**
     * @return array{
     *     stickyNav: bool,
     *     showNav: bool,
     *     showBrand: bool,
     *     showPageHeader: bool,
     *     heroView: ?string,
     *     discoverySidebarView: ?string,
     *     threadSidebarView: ?string,
     * }
     */
    public function resolve(): array
    {
        return [
            'stickyNav' => $this->boolOption('sticky_nav', true),
            'showNav' => $this->boolOption('show_nav', true),
            'showBrand' => $this->boolOption('show_brand', true),
            'showPageHeader' => $this->boolOption('show_page_header', true),
            'heroView' => $this->nullableViewName('hero_view'),
            'discoverySidebarView' => $this->nullableViewName('discovery_sidebar_view'),
            'threadSidebarView' => $this->nullableViewName('thread_sidebar_view'),
        ];
    }

    private function boolOption(string $key, bool $default): bool
    {
        $value = $this->config->get("forum-livewire.{$key}", $default);

        return is_bool($value) ? $value : $default;
    }

    private function nullableViewName(string $key): ?string
    {
        $value = $this->config->get("forum-livewire.{$key}");

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
