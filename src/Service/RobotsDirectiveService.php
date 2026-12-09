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
 * A route asks it through its default `_robots`, set by any bundle without
 * depending on this one — a sign-in page, an account's —:
 *
 *     #[Route('/login', name: 'login', defaults: ['_robots' => 'noindex, nofollow'])]
 *
 * Symfony copies a route's defaults to the request's attributes: the page reads
 * it there, the sitemap on the route, which it leaves out.
 */
class RobotsDirectiveService
{
    final public const string ROUTE_DEFAULT = '_robots';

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

        $directive = $request?->attributes->get(self::ROUTE_DEFAULT);

        return is_string($directive) && '' !== $directive ? $directive : null;
    }

    /**
     * Whether the route keeps its page out of the search engines' index.
     */
    public function isNoindex(Route $route): bool
    {
        $directive = $route->getDefault(self::ROUTE_DEFAULT);

        return is_string($directive) && str_contains($directive, 'noindex');
    }
}
