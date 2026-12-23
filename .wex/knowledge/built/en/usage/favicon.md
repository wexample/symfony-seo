## What it does

Browsers ask for `/favicon.ico` on every site, whether the page declares an icon or not. Without a file, each visit logs a 404. The route `seo_favicon` answers `/favicon.ico` with a neutral icon shipped in the bundle (`src/Resources/favicon/favicon.ico`, a dark disc at 16, 32 and 48 px), served as `image/x-icon` and cached publicly for a day.

It comes with the same routes import as `/robots.txt`:

```yaml
wexample_symfony_seo:
  resource: '@WexampleSymfonySeoBundle/Resources/config/routes.yaml'
```

## Replacing it

The route is a fallback. A `public/favicon.ico` in the app is served by the web server before the request reaches PHP, so an app replaces the default icon just by adding the file. The same precedence that makes a static `robots.txt` a trap works in your favour here.

To serve an icon kept elsewhere, or to turn the route off:

```yaml
wexample_symfony_seo:
  favicon:
    enabled: true                                        # false: the route answers 404
    path: '%kernel.project_dir%/assets/brand/favicon.ico' # null: the bundled icon
```

## Every icon from one picture

Browsers ask for more than `/favicon.ico`: an iPhone for `/apple-touch-icon.png`, Android and an installed app for the icons of a web app manifest. Given one square picture — a PNG of 512 px or more —, the bundle draws them all:

```yaml
wexample_symfony_seo:
  favicon:
    source: '%kernel.project_dir%/public/images/logo/icon-512.png'
    theme_color: '#c7362a' # optional: the manifest's colour and <meta name="theme-color">
```

| Address | What it holds |
|---|---|
| `/favicon.ico` | 16, 32 and 48 px, each a PNG inside the .ico |
| `/apple-touch-icon.png` | 180 px |
| `/icon-192.png`, `/icon-512.png` | the manifest's icons |
| `/manifest.webmanifest` | the app's name (`open_graph.site_name`), its icons, its colour |

Every page's head names them (`FaviconLinkProvider`, through symfony-loader's head links) — `icon`, `apple-touch-icon`, `manifest` — and carries the colour (`ThemeColorMetaProvider`). A picture not quite square is centred whole, never stretched. Each icon is drawn once, with the gd extension, and kept in `var/cache/<env>/wexample_symfony_seo/favicon/` under a name the source's size and date are part of: a new picture is drawn again, the same one is not.

`source` wins over `path`. Without it, only `/favicon.ico` is served — `path`, or the bundled icon —, the other addresses answer 404 and the head names nothing.

As for `/favicon.ico`, a file of the same name in `public/` is served by the web server instead: an app moving to `source` deletes its own `public/favicon.ico` and `public/apple-touch-icon.png`.

## When the route is never reached

Some web server configurations answer static extensions themselves and never fall back to PHP, for example an nginx `location ~* \.(ico|css|js)$ { ... }` block with no `try_files ... /index.php`. The 404 then comes from the server, not from Symfony. Check on the deployed site:

```bash
curl -I https://example.com/favicon.ico
```
