<?php

namespace Wexample\SymfonySeo\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Wexample\SymfonyHelpers\Interface\HeadMetaProviderInterface;

/**
 * Prints what the response asks of the search engines in the page's head
 * (RobotsDirectiveService): an app closed to them, or a page whose route asks
 * it. robots.txt keeps a crawler from fetching a page, not a search engine from
 * listing an address it found elsewhere — a link in a mail, a chat —: only the
 * page itself can ask not to be listed.
 */
class RobotsMetaProvider implements HeadMetaProviderInterface
{
    public function __construct(
        private readonly RobotsDirectiveService $directives,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function getHeadMeta(array $document): array
    {
        $directive = $this->directives->getDirective($this->requestStack->getMainRequest());

        return null === $directive
            ? []
            : [['name' => 'robots', 'content' => $directive]];
    }
}
