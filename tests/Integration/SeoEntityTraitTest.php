<?php

namespace Wexample\SymfonySeo\Tests\Integration;

use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonySeo\Tests\Fixtures\Entity\Picture;
use Wexample\SymfonySeo\Tests\Fixtures\Entity\SharedPage;

class SeoEntityTraitTest extends KernelTestCase
{
    public function testTheWordsAndThePictureAreKept(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $picture = new Picture('cover.png');
        $page = (new SharedPage())
            ->setSeoTitle('Piloter ou subir ?')
            ->setSeoDescription('Les arbitrages à poser avant de déployer l’IA.')
            ->setSeoImage($picture);
        $entityManager->persist($picture);
        $entityManager->persist($page);
        $entityManager->flush();
        $entityManager->clear();

        $reloaded = $entityManager->find(SharedPage::class, $page->getId());
        $this->assertSame('Piloter ou subir ?', $reloaded->getSeoTitle());
        $this->assertSame('Les arbitrages à poser avant de déployer l’IA.', $reloaded->getSeoDescription());
        $this->assertInstanceOf(Picture::class, $reloaded->getSeoImage());
        $this->assertSame('cover.png', $reloaded->getSeoImage()->name);
    }

    public function testWithoutThemThePageSpeaksForItself(): void
    {
        $page = new SharedPage();

        $this->assertNull($page->getSeoTitle());
        $this->assertNull($page->getSeoDescription());
        $this->assertNull($page->getSeoImage());
    }
}
