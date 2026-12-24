# SEO fields of an entity

What an entity tells search engines and shared links in place of its page's own words and picture. Two traits, taken apart:

| Trait | Interface | Holds |
|---|---|---|
| `SeoEntityTrait` | `SeoEntityInterface` | `seoTitle` (255), `seoDescription` (text) |
| `SeoImageEntityTrait` | `SeoImageEntityInterface` | `seoImage`: a file of the media library |

```php
#[ORM\Entity]
class Article extends AbstractEntity implements SeoEntityInterface, SeoImageEntityInterface
{
    use SeoEntityTrait;
    use SeoImageEntityTrait;
}
```

Null, the page's own title, summary and cover are used: they are an override, not a second copy to keep up.

The picture points at `MediaEntityInterface` (symfony-helpers), which symfony-media resolves to its `Media` by itself: this package does not depend on the library, and an application without it takes `SeoEntityTrait` alone. The picture is often the cover again in a format the social networks read — a PNG where the cover is a WebP.
