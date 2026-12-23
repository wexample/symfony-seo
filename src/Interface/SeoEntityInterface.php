<?php

namespace Wexample\SymfonySeo\Interface;

/**
 * An entity telling search engines and shared links something else than what
 * its page shows (SeoEntityTrait): a title fitting a result, a description of
 * the length a result shows. Null, the page's own title and summary are used.
 */
interface SeoEntityInterface
{
    public function getSeoTitle(): ?string;

    public function setSeoTitle(?string $seoTitle): static;

    public function getSeoDescription(): ?string;

    public function setSeoDescription(?string $seoDescription): static;
}
