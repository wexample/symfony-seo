<?php

namespace Wexample\SymfonySeo\Interface;

use Wexample\SymfonyHelpers\Entity\Interfaces\MediaEntityInterface;

/**
 * An entity shared with a picture of its own (SeoImageEntityTrait): the card a
 * link shows on a social network — often the cover again, in a format the
 * networks read (a PNG rather than a WebP).
 */
interface SeoImageEntityInterface
{
    public function getSeoImage(): ?MediaEntityInterface;

    public function setSeoImage(?MediaEntityInterface $seoImage): static;
}
