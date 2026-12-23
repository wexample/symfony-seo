<?php

namespace Wexample\SymfonySeo\Repository;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonySeo\Entity\PathRedirect;
use Wexample\SymfonySeo\Entity\Traits\Manipulator\PathRedirectEntityManipulatorTrait;

/**
 * @method PathRedirect|null find($id, $lockMode = null, $lockVersion = null)
 */
class PathRedirectRepository extends AbstractRepository
{
    use PathRedirectEntityManipulatorTrait;

    public function createNewPathRedirect(
        string $path,
        string $target,
        bool $permanent = true
    ): PathRedirect {
        return new PathRedirect($path, $target, $permanent);
    }

    /** The redirect of an address, however its slashes and characters are written. */
    public function findOneByPath(string $path): ?PathRedirect
    {
        return $this->findOneBy(['path' => PathRedirect::normalize($path)]);
    }
}
