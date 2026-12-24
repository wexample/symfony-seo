# Moved addresses

A page moved, a slug changed, a former site's urls brought over: the address no longer answers, and whoever follows it — a search engine, a link in a newsletter, a bookmark — is sent where the page now is. One `PathRedirect` per address, in the database:

```php
$redirect = $pathRedirectRepository->createNewPathRedirect('/hebergement-vert/', '/fr/articles/hebergement-web-ecoresponsable');
$entityManager->persist($redirect);
$entityManager->flush();
```

The target is a path of the site or a whole url. A redirect is permanent (301) unless told otherwise (`false`, a 302, for a move that may come back). The query of the request goes along, unless the target has one of its own.

An address is read the same whatever its slashes and the encoding of its characters: `/hebergement-vert`, `/hebergement-vert/` and `hebergement%2Dvert` are one (`PathRedirect::normalize()`), and `findOneByPath()` finds it from any of them.

## When it is read

Only once nothing answers the address: `PathRedirectSubscriber` listens to the 404 of a `GET` or `HEAD`, so a page that exists is never redirected and costs no query. It runs before symfony-translations sends an address without a language to the visitor's: a redirect written for an address is what it meant.

The table comes with the bundle's mapping: generate and run a migration once. A test whose kernel answers a 404 needs the table too: the package's own tests create the schema (`CreatesSchemaTrait`).

A whole host moved — a former domain pointed at the same server — is `redirect_hosts` in the configuration, answered before anything else.
