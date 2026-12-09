## Delete `public/robots.txt` first

A static `public/robots.txt` wins over the route: the web server serves the file before the request ever reaches PHP, and the rules declared by the bundles are silently never sent. Installing this bundle means deleting that file. No application test catches it — only a request on the deployed site shows which one answers:

```bash
curl -i https://example.com/robots.txt
```

## What it does

`/robots.txt` is served by Symfony, route `seo_robots`, as `text/plain; charset=UTF-8`. Its body is the sum of what the installed bundles declare, plus what the app adds in configuration. A bundle that exposes paths crawlers should not follow declares them once, and every app installing it serves them.

The path breaks the rule that a path read by a program opens on an underscore: the standard sets it, as it does for `/api`.

## Installing

```yaml
# config/routes/wexample_symfony_seo.yaml
wexample_symfony_seo:
  resource: '@WexampleSymfonySeoBundle/Resources/config/routes.yaml'
```

## Declaring rules from a bundle or an app

Implement `RobotsProviderInterface` on any autoconfigured service — nothing else to register:

```php
use Wexample\SymfonySeo\Class\RobotsRule;
use Wexample\SymfonySeo\Interface\RobotsProviderInterface;

class TunnelRobotsProvider implements RobotsProviderInterface
{
    public function getRobotsRules(): array
    {
        return [
            new RobotsRule(disallow: ['/tunnel/']),
            new RobotsRule(disallow: ['/drafts/'], userAgent: 'Googlebot'),
        ];
    }
}
```

`RobotsRule` takes `disallow`, `allow` and `userAgent` (default `*`). Rules on the same user-agent, from any number of providers, are merged into one block, in the order the user-agents were first declared, matched case-insensitively. Inside a block `Allow` lines come before `Disallow` lines, which is what Google and Bing read on overlapping paths. A rule with neither list opens no block.

## Configuration

```yaml
wexample_symfony_seo:
  robots:
    enabled: true          # false: the route answers 404
    disallow_all: false    # true: the whole body becomes `User-agent: *` / `Disallow: /`
    disallow_query: true   # `Disallow: /*?` for every user-agent
    sitemaps:
      - 'https://example.com/sitemap.xml'
    extra: |
      Crawl-delay: 10
```

- `disallow_all` is meant for staging environments, which get indexed because nobody thought of them, and for apps behind a sign-in. It overrides providers, `extra` and `sitemaps` alike; set it in `config/packages/<env>/` rather than deploying a different file per environment. It also adds `<meta name="robots" content="noindex, nofollow">` to every page's head and `X-Robots-Tag: noindex, nofollow` to every response (see below).
- `disallow_query`, on by default, keeps the crawlers off every address with a query. Such an address is a variant of a page whose canonical is the address without it — a table sorted, filtered, paged —, and crawled they multiply without end: every column, every filter, every language. A site lost 100,000 requests a day to GPTBot reading one demo table that way. The pattern is written once, without a language prefix; Google, Bing and the AI crawlers read the wildcard. Turn it off for a site whose query addresses are pages of their own.
- `extra` is written as is after the user-agent blocks.
- `sitemaps` are global lines, tied to no user-agent, and close the file.

## What it does not do

`robots.txt` only says "do not crawl", never "do not index", and only polite crawlers read it. A URL disallowed here may still show up in results if it is linked from elsewhere. Keeping a page out of the index takes the page itself saying so: with `disallow_all`, every page rendered by symfony-loader carries `<meta name="robots" content="noindex, nofollow">` in its head (`RobotsMetaProvider`, through `HeadMetaProviderInterface`). Files that are not pages — a PDF, an image — have no head: every response the app sends carries `X-Robots-Tag: noindex, nofollow` as well (`RobotsHeaderSubscriber`), unless it set that header itself. A file the web server serves alone, from `public/`, never reaches the app and gets neither.

## Keeping one page out of the index

A page an app opens to everyone but has no reason to show in search results — a sign-in form, a password reset, an account's settings — says so through its route's option `robots`, as it leaves the sitemap through `sitemap: false`, set by any bundle without depending on this one:

```php
#[Route('/login', name: 'login', options: ['robots' => 'noindex, nofollow'])]
```

On a controller's class, it holds for every route of the class:

```php
#[Route(options: ['robots' => 'noindex, nofollow'])]
final class SecurityController extends AbstractController
```

The page carries the directive as its robots meta and its `X-Robots-Tag` header, and the sitemap leaves the route out (`RobotsDirectiveService`). The route table is not read at each request: `RobotsRouteLoader` copies the option to the route's defaults (`_robots`) as the routes are loaded, which the router's cache keeps and the request carries as an attribute. `disallow_all` still wins over it: the whole app is then `noindex, nofollow`.
