<?php

namespace Wexample\SymfonySeo\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;

/**
 * What a response asks of the search engines: nothing for most, `noindex,
 * nofollow` for every one in an app closed to them (`robots.disallow_all`),
 * and for the pages whose route asks it.
 *
 * A route asks it through its option `robots`, as it leaves the sitemap through
 * `sitemap: false`, set by any bundle without depending on this one — a sign-in
 * page, an account's —:
 *
 *     #[Route('/login', name: 'login', options: ['robots' => 'noindex, nofollow'])]
 *
 * The sitemap reads the option on the route. The page reads it on its request:
 * RobotsRouteLoader copies it to the route's defaults as the routes are loaded,
 * which the router's cache keeps and Symfony gives the request as attributes —
 * no route table read at each request.
 */
class RobotsDirectiveService
{
    final public const string OPTION = 'robots';

    /**
     * Where RobotsRouteLoader copies the option, for the request to carry it: the
     * option is what a route sets.
     */
    final public const string ATTRIBUTE = '_robots';

    final public const string NOINDEX = 'noindex, nofollow';

    public function __construct(
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_ROBOTS_DISALLOW_ALL)]
        private readonly bool $disallowAll,
    ) {
    }

    /**
     * @return string|null the directive, as `X-Robots-Tag` and the robots meta say it; null when there is none
     */
    public function getDirective(?Request $request): ?string
    {
        if ($this->disallowAll) {
            return self::NOINDEX;
        }

        $directive = $request?->attributes->get(self::ATTRIBUTE);

        return is_string($directive) && '' !== $directive ? $directive : null;
    }

    /**
     * Whether the route keeps its page out of the search engines' index.
     */
    public function isNoindex(Route $route): bool
    {
        $directive = $route->getOption(self::OPTION);

        return is_string($directive) && str_contains($directive, 'noindex');
    }
}
