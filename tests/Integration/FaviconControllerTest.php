<?php

namespace Wexample\SymfonySeo\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Wexample\SymfonySeo\Service\FaviconLinkProvider;
use Wexample\SymfonySeo\Tests\Traits\CreatesSchemaTrait;

class FaviconControllerTest extends WebTestCase
{
    use CreatesSchemaTrait;

    public function testTheRouteServesTheBundledIcon(): void
    {
        $client = static::createClient();
        $client->request('GET', '/favicon.ico');

        $response = $client->getResponse();
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('image/x-icon', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(
            realpath(__DIR__.'/../../src/Resources/favicon/favicon.ico'),
            $response->getFile()->getRealPath()
        );
    }

    public function testWithoutASourceTheOtherIconsAreNotOfferedNorNamed(): void
    {
        $client = static::createClient();
        // An icon not offered is a page found nowhere, which reads the redirects
        // of the one kernel every request is served by.
        $client->disableReboot();
        self::createSchema();

        foreach (['/apple-touch-icon.png', '/icon-192.png', '/manifest.webmanifest'] as $path) {
            $client->request('GET', $path);
            $this->assertSame(404, $client->getResponse()->getStatusCode(), $path);
        }

        /** @var FaviconLinkProvider $provider */
        $provider = static::getContainer()->get('test.favicon_link_provider');
        $this->assertSame([], $provider->getHeadLinks());
        $this->assertSame([], static::getContainer()->get('test.theme_color_meta_provider')->getHeadMeta(['title' => '', 'description' => null, 'url' => null]));
    }
}
