<?php

namespace Wexample\SymfonySeo\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;
use Wexample\SymfonySeo\Class\SitemapEntry;
use Wexample\SymfonySeo\Class\SitemapRoute;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;
use Wexample\SymfonySeo\Interface\SitemapProviderInterface;

/**
 * The pages a visitor can open, read off the routes rather than listed by
 * hand: those answering GET with no parameter to guess, in every language
 * their path offers, joined by those the providers name — a route with a
 * parameter, filled in by the app that knows its values. Left out: paths for programs (`/_…`, `/api`), files
 * (`/robots.txt`), pages behind a sign-in (`#[IsGranted]` or the app's
 * `access_control`), routes with the
 * option `sitemap: false` or kept out of the index (option `robots`,
 * RobotsDirectiveService), what robots.txt keeps crawlers from, and what the
 * app excludes.
 */
class SitemapService
{
    final public const string TAG_PROVIDER = 'wexample_symfony_seo.sitemap_provider';
    private const string LOCALE = '_locale';
    // A route option any bundle may set, false to keep a route out — a
    // redirect, say — without depending on this one.
    final public const string OPTION = 'sitemap';
    // Read by name: the security bundle is not a dependency of this one.
    private const string IS_GRANTED = 'Symfony\\Component\\Security\\Http\\Attribute\\IsGranted';
    // The only role an `access_control` rule may ask that lets a crawler in.
    private const string PUBLIC_ACCESS = 'PUBLIC_ACCESS';

    /**
     * @param string[] $exclude
     * @param iterable<SitemapProviderInterface> $providers
     */
    public function __construct(
        private readonly RouterInterface $router,
        private readonly RobotsService $robotsService,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_SITEMAP_ENABLED)]
        private readonly bool $enabled,
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_SITEMAP_EXCLUDE)]
        private readonly array $exclude,
        // The app's `access_control`, a Symfony\Component\Security\Http\AccessMapInterface;
        // null without the security bundle.
        #[Autowire(service: 'security.access_map')]
        private readonly ?object $accessMap = null,
        #[AutowireIterator(self::TAG_PROVIDER)]
        private readonly iterable $providers = [],
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_SITEMAP_MAX_URLS)]
        private readonly int $maxUrls = 50000,
        private readonly RobotsDirectiveService $directives = new RobotsDirectiveService(false),
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Whether the pages exceed what one file may list: /sitemap.xml is then an
     * index of the files holding them.
     *
     * @param SitemapEntry[] $entries
     */
    public function isSplit(array $entries): bool
    {
        return count($entries) > $this->maxUrls;
    }

    /**
     * @param SitemapEntry[] $entries
     */
    public function getFileCount(array $entries): int
    {
        return max(1, (int) ceil(count($entries) / $this->maxUrls));
    }

    /**
     * The entries one file lists, from 1.
     *
     * @param SitemapEntry[] $entries
     *
     * @return SitemapEntry[]
     */
    public function getFileEntries(array $entries, int $file): array
    {
        return array_slice($entries, ($file - 1) * $this->maxUrls, $this->maxUrls);
    }

    /**
     * @return SitemapEntry[]
     */
    public function getEntries(): array
    {
        $entries = [];

        foreach ($this->router->getRouteCollection() as $name => $route) {
            if ($this->isPage($route)) {
                array_push($entries, ...$this->getRouteEntries(new SitemapRoute($name), $route));
            }
        }

        foreach ($this->providers as $provider) {
            foreach ($provider->getSitemapRoutes() as $sitemapRoute) {
                $route = $this->router->getRouteCollection()->get($sitemapRoute->name);

                if (null !== $route && ! $this->isGuarded((string) $route->getDefault('_controller'))) {
                    array_push($entries, ...$this->getRouteEntries($sitemapRoute, $route));
                }
            }
        }

        return $entries;
    }

    /**
     * The page in each language its path offers, each one pointing at the
     * others.
     *
     * @return SitemapEntry[]
     */
    private function getRouteEntries(SitemapRoute $sitemapRoute, Route $route): array
    {
        $locales = $this->getLocales($route);

        if (empty($locales)) {
            $url = $this->router->generate($sitemapRoute->name, $sitemapRoute->parameters, UrlGeneratorInterface::ABSOLUTE_URL);

            return $this->isListed($url) ? [new SitemapEntry($url)] : [];
        }

        $alternates = [];

        foreach ($locales as $locale) {
            $alternates[str_replace('_', '-', $locale)] = $this->router->generate(
                $sitemapRoute->name,
                [self::LOCALE => $locale] + $sitemapRoute->parameters,
                UrlGeneratorInterface::ABSOLUTE_URL
            );
        }

        $default = $route->getDefault(self::LOCALE);

        if (in_array($default, $locales, true)) {
            $alternates['x-default'] = $alternates[str_replace('_', '-', $default)];
        }

        $entries = [];

        foreach ($locales as $locale) {
            $url = $alternates[str_replace('_', '-', $locale)];

            if ($this->isListed($url)) {
                $entries[] = new SitemapEntry($url, $alternates);
            }
        }

        return $entries;
    }

    /**
     * Opened by GET, and nothing in its path but the language to fill in.
     */
    private function isPage(Route $route): bool
    {
        // Kept out of the index by its route, or out of the sitemap.
        if (false === $route->getOption(self::OPTION) || $this->directives->isNoindex($route)) {
            return false;
        }

        $methods = $route->getMethods();

        if (! empty($methods) && ! in_array('GET', $methods, true)) {
            return false;
        }

        $path = $route->getPath();

        if (str_starts_with($path, '/_') || str_starts_with($path, '/api')) {
            return false;
        }

        // A file — robots.txt, favicon.ico, this sitemap — rather than a page.
        if (str_contains(basename($path), '.')) {
            return false;
        }

        foreach ($route->compile()->getPathVariables() as $variable) {
            if (self::LOCALE !== $variable && ! $route->hasDefault($variable)) {
                return false;
            }
        }

        return ! $this->isGuarded((string) $route->getDefault('_controller'));
    }

    /**
     * Whether the controller asks for a permission, on its class or its
     * method: a page a crawler would only be turned away from.
     */
    private function isGuarded(string $controller): bool
    {
        [$class, $method] = array_pad(explode('::', $controller, 2), 2, '__invoke');

        if (! class_exists($class)) {
            return false;
        }

        $reflection = new \ReflectionClass($class);

        if (! empty($reflection->getAttributes(self::IS_GRANTED))) {
            return true;
        }

        return $reflection->hasMethod($method)
            && ! empty($reflection->getMethod($method)->getAttributes(self::IS_GRANTED));
    }

    /**
     * The languages the path offers, from its requirement: `en|fr|pt_BR`.
     *
     * @return string[]
     */
    private function getLocales(Route $route): array
    {
        if (! in_array(self::LOCALE, $route->compile()->getPathVariables(), true)) {
            return [];
        }

        // Localized routes carry the list written through preg_quote(), which
        // escapes the hyphen of `zh-Hant`: read back as the locale is written.
        $requirement = str_replace('\\-', '-', (string) $route->getRequirement(self::LOCALE));

        return preg_match('/^[\w-]+(\|[\w-]+)*$/', $requirement)
            ? explode('|', $requirement)
            : [];
    }

    private function isListed(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($this->robotsService->isDisallowed($path)) {
            return false;
        }

        foreach ($this->exclude as $pattern) {
            if (preg_match('{'.$pattern.'}', $path)) {
                return false;
            }
        }

        return ! $this->isRestricted($url);
    }

    /**
     * Whether an `access_control` rule asks a role of whoever opens the page:
     * one the controller does not guard itself, closed by the app's security
     * configuration — a crawler would be sent to the sign-in.
     */
    private function isRestricted(string $url): bool
    {
        if (null === $this->accessMap) {
            return false;
        }

        [$roles] = $this->accessMap->getPatterns(Request::create($url));

        return ! empty(array_diff($roles ?? [], [self::PUBLIC_ACCESS]));
    }
}
