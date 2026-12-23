<?php

namespace Wexample\SymfonySeo\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;
use Wexample\SymfonySeo\Service\FaviconService;

/**
 * The icons a browser or a phone asks a site for, at the addresses they look
 * for them unasked. Only reached when the app has no such file in public/:
 * the web server serves a static file first.
 */
#[AsController]
class FaviconController
{
    final public const string ROUTE_FAVICON = 'seo_favicon';

    final public const string ROUTE_APPLE_TOUCH_ICON = 'seo_apple_touch_icon';

    final public const string ROUTE_MANIFEST_ICON = 'seo_manifest_icon';

    final public const string ROUTE_MANIFEST = 'seo_manifest';

    private const int MAX_AGE = 86400;

    public function __construct(
        private readonly FaviconService $faviconService,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_ENABLED)]
        private readonly bool $enabled,
    ) {
    }

    /**
     * Drawn from `favicon.source` when the app gives one; else the .ico of
     * `favicon.path`, else the neutral one shipped with the bundle.
     */
    #[Route(
        path: '/favicon.ico',
        name: self::ROUTE_FAVICON,
        methods: ['GET', 'HEAD']
    )]
    public function favicon(
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_PATH)]
        string $path,
    ): Response {
        $this->denyUnlessEnabled();

        if ($this->faviconService->hasSource()) {
            return $this->cacheable(new Response($this->faviconService->getFavicon(), headers: ['Content-Type' => 'image/x-icon']));
        }

        return $this->cacheable(new BinaryFileResponse($path, headers: ['Content-Type' => 'image/x-icon']));
    }

    /** What an iPhone or an iPad shows for a site kept on its home screen. */
    #[Route(
        path: '/apple-touch-icon.png',
        name: self::ROUTE_APPLE_TOUCH_ICON,
        methods: ['GET', 'HEAD']
    )]
    public function appleTouchIcon(): Response
    {
        $this->denyUnlessDrawn();

        return $this->cacheable(new Response($this->faviconService->getAppleTouchIcon(), headers: ['Content-Type' => 'image/png']));
    }

    #[Route(
        path: '/icon-{size}.png',
        name: self::ROUTE_MANIFEST_ICON,
        requirements: ['size' => '192|512'],
        methods: ['GET', 'HEAD']
    )]
    public function manifestIcon(int $size): Response
    {
        $this->denyUnlessDrawn();

        return $this->cacheable(new Response($this->faviconService->getManifestIcon($size), headers: ['Content-Type' => 'image/png']));
    }

    /**
     * What Android and a browser installing the site as an app read: its
     * name, its icons, its colour.
     */
    #[Route(
        path: '/manifest.webmanifest',
        name: self::ROUTE_MANIFEST,
        methods: ['GET', 'HEAD']
    )]
    public function manifest(
        UrlGeneratorInterface $urlGenerator,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_OPEN_GRAPH_SITE_NAME)]
        ?string $siteName,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_THEME_COLOR)]
        ?string $themeColor,
    ): Response {
        $this->denyUnlessDrawn();

        $manifest = array_filter([
            'name' => $siteName,
            'short_name' => $siteName,
            'start_url' => '/',
            'display' => 'browser',
            'theme_color' => $themeColor,
            'background_color' => $themeColor,
            'icons' => array_map(
                static fn (int $size): array => [
                    'src' => $urlGenerator->generate(self::ROUTE_MANIFEST_ICON, ['size' => $size]),
                    'sizes' => $size.'x'.$size,
                    'type' => 'image/png',
                ],
                FaviconService::MANIFEST_SIZES
            ),
        ], static fn (mixed $value): bool => null !== $value);

        $response = new JsonResponse($manifest, headers: ['Content-Type' => 'application/manifest+json']);
        $response->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->cacheable($response);
    }

    private function denyUnlessEnabled(): void
    {
        if (! $this->enabled) {
            throw new NotFoundHttpException('The favicon of this app is not served by symfony-seo.');
        }
    }

    /** The other icons exist only drawn from a picture of the app's own. */
    private function denyUnlessDrawn(): void
    {
        $this->denyUnlessEnabled();

        if (! $this->faviconService->hasSource()) {
            throw new NotFoundHttpException('No favicon.source to draw this icon from.');
        }
    }

    private function cacheable(Response $response): Response
    {
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);

        return $response;
    }
}
