<?php

namespace Wexample\SymfonySeo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Wexample\SymfonySeo\Service\RobotsDirectiveService;
use Wexample\SymfonySeo\Service\RobotsMetaProvider;

class RobotsMetaProviderTest extends TestCase
{
    private function meta(
        bool $disallowAll,
        Request $request
    ): array {
        $requestStack = new RequestStack();
        $requestStack->push($request);

        return (new RobotsMetaProvider(new RobotsDirectiveService($disallowAll), $requestStack))->getHeadMeta([]);
    }

    public function testAClosedAppAsksItOnEveryPage(): void
    {
        $this->assertSame([['name' => 'robots', 'content' => 'noindex, nofollow']], $this->meta(true, new Request()));
    }

    public function testAPageAsksWhatItsRouteSays(): void
    {
        $this->assertSame([['name' => 'robots', 'content' => 'noindex']], $this->meta(false, new Request(attributes: ['_robots' => 'noindex'])));
    }

    public function testAnOpenPageAsksNothing(): void
    {
        $this->assertSame([], $this->meta(false, new Request()));
    }
}
