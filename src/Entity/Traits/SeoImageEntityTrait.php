<?php

namespace Wexample\SymfonySeo\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\Interfaces\MediaEntityInterface;

/**
 * The picture an entity is shared with (SeoImageEntityInterface): a file of
 * the media library, which symfony-media resolves MediaEntityInterface to.
 * Apart from SeoEntityTrait: an application without the library takes the
 * words and not the picture.
 */
trait SeoImageEntityTrait
{
    #[ORM\ManyToOne(targetEntity: MediaEntityInterface::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?MediaEntityInterface $seoImage = null;

    public function getSeoImage(): ?MediaEntityInterface
    {
        return $this->seoImage;
    }

    public function setSeoImage(?MediaEntityInterface $seoImage): static
    {
        $this->seoImage = $seoImage;

        return $this;
    }
}
