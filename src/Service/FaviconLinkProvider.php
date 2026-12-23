<?php

namespace Wexample\SymfonySeo\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Wexample\SymfonyHelpers\Interface\HeadLinkProviderInterface;
use Wexample\SymfonySeo\Controller\FaviconController;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;

/**
 * The icons drawn from `favicon.source`, named in every page's head: a
 * browser finds /favicon.ico unasked, the manifest only when told. Nothing
 * without a source — the bundled .ico needs no link.
 */
class FaviconLinkProvider implements HeadLinkProviderInterface
{
    public function __construct(
        private readonly FaviconService $faviconService,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_ENABLED)]
        private readonly bool $enabled,
    ) {
    }

    public function getHeadLinks(): array
    {
        if (! $this->enabled || ! $this->faviconService->hasSource()) {
            return [];
        }

        return [
            ['rel' => 'icon', 'href' => $this->urlGenerator->generate(FaviconController::ROUTE_FAVICON), 'sizes' => '48x48'],
            ['rel' => 'apple-touch-icon', 'href' => $this->urlGenerator->generate(FaviconController::ROUTE_APPLE_TOUCH_ICON)],
            ['rel' => 'manifest', 'href' => $this->urlGenerator->generate(FaviconController::ROUTE_MANIFEST)],
        ];
    }
}
