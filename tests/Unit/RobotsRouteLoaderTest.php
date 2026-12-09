<?php

namespace Wexample\SymfonySeo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Wexample\SymfonySeo\Routing\RobotsRouteLoader;

class RobotsRouteLoaderTest extends TestCase
{
    public function testARouteAskingTheSearchEnginesCarriesItToItsRequests(): void
    {
        $routes = new RouteCollection();
        $routes->add('login', new Route('/login', options: ['robots' => 'noindex, nofollow']));
        $routes->add('page', new Route('/page'));

        $inner = $this->createStub(LoaderInterface::class);
        $inner->method('load')->willReturn($routes);

        $loaded = (new RobotsRouteLoader($inner))->load('routes.yaml');

        $this->assertSame('noindex, nofollow', $loaded->get('login')->getDefault('_robots'));
        $this->assertFalse($loaded->get('page')->hasDefault('_robots'));
    }
}
