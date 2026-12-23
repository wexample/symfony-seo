<?php

namespace Wexample\SymfonySeo\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Wexample\SymfonySeo\Entity\PathRedirect;
use Wexample\SymfonySeo\Repository\PathRedirectRepository;
use Wexample\SymfonySeo\Tests\Traits\CreatesSchemaTrait;

class PathRedirectSubscriberTest extends WebTestCase
{
    use CreatesSchemaTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        self::createSchema();
        $entityManager = self::getContainer()->get('doctrine')->getManager();

        $repository = self::getContainer()->get(PathRedirectRepository::class);
        $entityManager->persist($repository->createNewPathRedirect('/old-article/', '/fr/articles/new-article'));
        $entityManager->persist($repository->createNewPathRedirect('/old-campaign', 'https://example.com/campaign?from=old', false));
        $entityManager->flush();
    }

    public function testAnAddressMovedIsSentWhereItsPageNowIsWithItsQuery(): void
    {
        $this->client->request('GET', '/old-article?utm_source=newsletter');

        $response = $this->client->getResponse();
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('/fr/articles/new-article?utm_source=newsletter', $response->headers->get('Location'));
    }

    public function testATargetWithAQueryOfItsOwnKeepsItAndATemporaryMoveSaysSo(): void
    {
        $this->client->request('GET', '/old-campaign/?utm_source=x');

        $response = $this->client->getResponse();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('https://example.com/campaign?from=old', $response->headers->get('Location'));
    }

    public function testAnAddressNoRedirectNamesStaysNotFound(): void
    {
        $this->client->request('GET', '/never-was');

        $this->assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testAPageThatExistsIsNeverRedirected(): void
    {
        self::getContainer()->get('doctrine')->getManager()->persist(new PathRedirect('/favicon.ico', '/elsewhere'));
        self::getContainer()->get('doctrine')->getManager()->flush();

        $this->client->request('GET', '/favicon.ico');

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function testAnAddressIsReadTheSameWhateverItsSlashesAndEncoding(): void
    {
        $this->assertSame('/old-article', PathRedirect::normalize('old%2Darticle/'));
        $this->assertSame('/', PathRedirect::normalize('/'));
        $this->assertSame('/a/b', PathRedirect::normalize('https://example.com/a/b/?x=1'));
    }
}
