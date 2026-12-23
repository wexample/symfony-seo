<?php

namespace Wexample\SymfonySeo\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Wexample\SymfonySeo\Repository\PathRedirectRepository;

/**
 * An address nothing answers, sent where its page now is when a redirect
 * names it (PathRedirect), its query carried along. Asked only once the
 * address is found to lead nowhere: the pages that exist cost no query.
 */
class PathRedirectSubscriber implements EventSubscriberInterface
{
    // Before symfony-translations sends an address without a language to the
    // visitor's (8): a redirect written for an address is what it meant.
    public const int PRIORITY = 16;

    public function __construct(
        private readonly PathRedirectRepository $repository,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onException', self::PRIORITY]];
    }

    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();

        if (! $event->isMainRequest()
            || ! $event->getThrowable() instanceof NotFoundHttpException
            || ! $request->isMethodSafe()) {
            return;
        }

        $redirect = $this->repository->findOneByPath($request->getPathInfo());

        if (null === $redirect) {
            return;
        }

        $target = $redirect->getTarget();
        $query = $request->getQueryString();

        if (null !== $query && ! str_contains($target, '?')) {
            $target .= '?'.$query;
        }

        if (str_starts_with($target, '/')) {
            $target = $request->getBasePath().$target;
        }

        $event->setResponse(new RedirectResponse($target, $redirect->isPermanent() ? 301 : 302));
    }
}
