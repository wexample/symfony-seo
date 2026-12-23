<?php

namespace Wexample\SymfonySeo\Tests\Traits;

use Doctrine\ORM\Tools\SchemaTool;

/**
 * The tables of the booted kernel's in-memory database: what a page found
 * nowhere reads, the redirects (PathRedirectSubscriber), among them.
 */
trait CreatesSchemaTrait
{
    protected static function createSchema(): void
    {
        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }
}
