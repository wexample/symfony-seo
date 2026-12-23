<?php

namespace Wexample\SymfonySeo\Entity\Traits\Manipulator;

use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;
use Wexample\SymfonySeo\Entity\PathRedirect;

trait PathRedirectEntityManipulatorTrait
{
    use EntityManipulatorTrait;

    public static function getEntityClassName(): string
    {
        return PathRedirect::class;
    }
}
