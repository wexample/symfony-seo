<?php

namespace Wexample\SymfonySeo\Tests\Fixtures\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Interfaces\MediaEntityInterface;

/**
 * A media of the library, as the fixture needs one: symfony-media is not
 * installed here.
 */
#[ORM\Entity]
class Picture extends AbstractEntity implements MediaEntityInterface
{
    #[ORM\Column(type: Types::STRING, length: 255)]
    public string $name;

    public function __construct(string $name)
    {
        parent::__construct();
        $this->name = $name;
    }
}
