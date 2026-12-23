<?php

namespace Wexample\SymfonySeo\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Wexample\SymfonyHelpers\Interface\HeadMetaProviderInterface;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;

/**
 * The app's colour (`favicon.theme_color`), which a browser paints around it
 * — the address bar on a phone, a window's title bar —, in every page's head.
 */
class ThemeColorMetaProvider implements HeadMetaProviderInterface
{
    public function __construct(
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_THEME_COLOR)]
        private readonly ?string $themeColor,
    ) {
    }

    public function getHeadMeta(array $document): array
    {
        return null === $this->themeColor ? [] : [['name' => 'theme-color', 'content' => $this->themeColor]];
    }
}
