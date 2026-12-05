<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\View\View;
use Livewire\Component;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Base class for Forum Livewire screen components sharing the configured layout and SEO metadata contract.
 */
#[ConfiguredLayout]
abstract class Screen extends Component
{
    /**
     * @return view-string
     */
    abstract protected function screenView(): string;

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return [];
    }

    protected function screenSeo(): ?SeoMetaData
    {
        return null;
    }

    protected function screenTitle(): ?string
    {
        return null;
    }

    protected function actorId(): ?string
    {
        return app(ForumActorResolver::class)->resolveActorId();
    }

    protected function requireActorId(): string
    {
        $actorId = $this->actorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }

    public function render(): ViewContract
    {
        $seo = $this->screenSeo();
        $view = app(ViewFactory::class)->make($this->screenView(), $this->screenData());

        if ($view instanceof View) {
            $view->__call('layoutData', [[
                'seo' => $seo,
                'title' => $seo?->isPublic === true ? ($seo->title ?? $this->screenTitle()) : $this->screenTitle(),
            ]]);
        }

        return $view;
    }
}
