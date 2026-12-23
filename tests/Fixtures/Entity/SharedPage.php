<?php

namespace Wexample\SymfonySeo\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonySeo\Entity\Traits\SeoEntityTrait;
use Wexample\SymfonySeo\Entity\Traits\SeoImageEntityTrait;
use Wexample\SymfonySeo\Interface\SeoEntityInterface;
use Wexample\SymfonySeo\Interface\SeoImageEntityInterface;

/**
 * An entity with the SEO words and picture, as an application writes one.
 */
#[ORM\Entity]
class SharedPage extends AbstractEntity implements SeoEntityInterface, SeoImageEntityInterface
{
    use SeoEntityTrait;
    use SeoImageEntityTrait;
}
