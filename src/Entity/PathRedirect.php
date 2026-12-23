<?php

namespace Wexample\SymfonySeo\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonySeo\Repository\PathRedirectRepository;

/**
 * An address the site no longer answers, sent where its page now is: a
 * page moved, a slug changed, a former site's urls. Read only when nothing
 * answers the address (PathRedirectSubscriber): a page that exists is never
 * redirected.
 */
#[ORM\Entity(repositoryClass: PathRedirectRepository::class)]
#[ORM\Table(name: 'seo_path_redirect')]
class PathRedirect extends AbstractEntity
{
    /**
     * As `normalize()` writes it. As long as an address can be: a former
     * site's path, its accents encoded, runs past 255 characters.
     */
    #[ORM\Column(type: Types::STRING, length: 2048, unique: true)]
    protected string $path;

    /** A path of the site or a whole url. */
    #[ORM\Column(type: Types::STRING, length: 2048)]
    protected string $target;

    /** 301 when the move is for good, 302 while it may come back. */
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    protected bool $permanent = true;

    public function __construct(
        string $path,
        string $target,
        bool $permanent = true
    ) {
        parent::__construct();

        $this->path = self::normalize($path);
        $this->setTarget($target, $permanent);
    }

    /**
     * `/old-page` for `/old-page/`, `old-page` or `/old%2Dpage`: an address
     * read the same whatever the slashes around it and the encoding of its
     * characters.
     */
    public static function normalize(string $path): string
    {
        return '/'.trim(rawurldecode((string) parse_url($path, PHP_URL_PATH)), '/');
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getTarget(): string
    {
        return $this->target;
    }

    public function isPermanent(): bool
    {
        return $this->permanent;
    }

    public function setTarget(
        string $target,
        bool $permanent = true
    ): static {
        $this->target = $target;
        $this->permanent = $permanent;

        return $this;
    }
}
