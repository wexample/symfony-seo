<?php

namespace Wexample\SymfonySeo\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Wexample\SymfonySeo\Service\FaviconLinkProvider;
use Wexample\SymfonySeo\Tests\Fixtures\App\FaviconAppKernel;
use Wexample\SymfonySeo\Tests\Traits\CreatesSchemaTrait;

/**
 * Every icon drawn from the fixture's 512 px picture.
 */
class FaviconSourceTest extends WebTestCase
{
    use CreatesSchemaTrait;

    protected static function getKernelClass(): string
    {
        return FaviconAppKernel::class;
    }

    public function testFaviconIcoHoldsAPictureForEachSize(): void
    {
        $response = $this->get('/favicon.ico');

        $this->assertSame('image/x-icon', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));

        $ico = $response->getContent();
        ['reserved' => $reserved, 'type' => $type, 'count' => $count] = unpack('vreserved/vtype/vcount', $ico);
        $this->assertSame([0, 1, 3], [$reserved, $type, $count]);

        $sizes = [];
        for ($index = 0; $index < $count; ++$index) {
            $entry = unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbpp/Vsize/Voffset', $ico, 6 + 16 * $index);
            $picture = getimagesizefromstring(substr($ico, $entry['offset'], $entry['size']));
            $this->assertSame([$entry['width'], $entry['width']], [$picture[0], $picture[1]]);
            $this->assertSame('image/png', $picture['mime']);
            $sizes[] = $entry['width'];
        }
        $this->assertSame([16, 32, 48], $sizes);
    }

    public function testTheAppleTouchIconAndTheManifestIconsHaveTheirSize(): void
    {
        foreach (['/apple-touch-icon.png' => 180, '/icon-192.png' => 192, '/icon-512.png' => 512] as $path => $size) {
            $response = $this->get($path);
            $picture = getimagesizefromstring($response->getContent());

            $this->assertSame('image/png', $response->headers->get('Content-Type'), $path);
            $this->assertSame([$size, $size], [$picture[0], $picture[1]], $path);
        }
    }

    public function testAnotherSizeIsNotOffered(): void
    {
        $client = static::createClient();
        // A size not offered is a page found nowhere, which reads the redirects.
        self::createSchema();
        $client->request('GET', '/icon-64.png');

        $this->assertSame(Response::HTTP_NOT_FOUND, $client->getResponse()->getStatusCode());
    }

    public function testTheManifestNamesTheAppItsIconsAndItsColour(): void
    {
        $response = $this->get('/manifest.webmanifest');
        $manifest = json_decode($response->getContent(), true);

        $this->assertSame('application/manifest+json', $response->headers->get('Content-Type'));
        $this->assertSame('Fixture App', $manifest['name']);
        $this->assertSame('#c7362a', $manifest['theme_color']);
        $this->assertSame(
            [['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'], ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png']],
            $manifest['icons']
        );
    }

    public function testTheHeadNamesThemAndTheColour(): void
    {
        self::bootKernel();
        /** @var FaviconLinkProvider $provider */
        $provider = self::getContainer()->get('test.favicon_link_provider');

        $this->assertSame(
            [
                ['rel' => 'icon', 'href' => '/favicon.ico', 'sizes' => '48x48'],
                ['rel' => 'apple-touch-icon', 'href' => '/apple-touch-icon.png'],
                ['rel' => 'manifest', 'href' => '/manifest.webmanifest'],
            ],
            $provider->getHeadLinks()
        );
        $this->assertSame([['name' => 'theme-color', 'content' => '#c7362a']], self::getContainer()->get('test.theme_color_meta_provider')->getHeadMeta(['title' => '', 'description' => null, 'url' => null]));
    }

    private function get(string $path): Response
    {
        self::ensureKernelShutdown();
        $client = static::createClient();
        $client->request('GET', $path);
        $response = $client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), $path);

        return $response;
    }
}
