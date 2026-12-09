<?php

namespace Wexample\SymfonySeo\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Wexample\SymfonySeo\Service\RobotsDirectiveService;

/**
 * Says what the response asks of the search engines in `X-Robots-Tag`
 * (RobotsDirectiveService): an app closed to them, or a page whose route asks
 * it. The head's meta only reaches the pages, and a file served by the app — a
 * PDF, an image, a download — has no head to carry it. A response that already
 * says what it wants keeps its own word.
 */
class RobotsHeaderSubscriber implements EventSubscriberInterface
{
    final public const string HEADER = 'X-Robots-Tag';

    public function __construct(
        private readonly RobotsDirectiveService $directives,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onResponse'];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (! $event->isMainRequest()) {
            return;
        }

        $directive = $this->directives->getDirective($event->getRequest());
        $headers = $event->getResponse()->headers;

        if (null !== $directive && ! $headers->has(self::HEADER)) {
            $headers->set(self::HEADER, $directive);
        }
    }
}
