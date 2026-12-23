<?php

namespace Wexample\SymfonySeo\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyHelpers\Interface\EntityFieldReaderInterface;
use Wexample\SymfonyHelpers\Interface\PathLocalizerInterface;
use Wexample\SymfonySeo\Interface\RobotsProviderInterface;
use Wexample\SymfonySeo\Interface\SitemapProviderInterface;
use Wexample\SymfonySeo\Service\RobotsService;
use Wexample\SymfonySeo\Service\SitemapService;

class WexampleSymfonySeoExtension extends AbstractWexampleSymfonyExtension
{
    public const string PARAMETER_ROBOTS_ENABLED = 'wexample_symfony_seo.robots.enabled';
    public const string PARAMETER_ROBOTS_DISALLOW_ALL = 'wexample_symfony_seo.robots.disallow_all';
    public const string PARAMETER_ROBOTS_DISALLOW_QUERY = 'wexample_symfony_seo.robots.disallow_query';
    public const string PARAMETER_ROBOTS_SITEMAPS = 'wexample_symfony_seo.robots.sitemaps';
    public const string PARAMETER_ROBOTS_EXTRA = 'wexample_symfony_seo.robots.extra';
    public const string PARAMETER_OPEN_GRAPH_ENABLED = 'wexample_symfony_seo.open_graph.enabled';
    public const string PARAMETER_OPEN_GRAPH_IMAGE = 'wexample_symfony_seo.open_graph.image';
    public const string PARAMETER_OPEN_GRAPH_SITE_NAME = 'wexample_symfony_seo.open_graph.site_name';
    public const string PARAMETER_SITEMAP_ENABLED = 'wexample_symfony_seo.sitemap.enabled';
    public const string PARAMETER_SITEMAP_EXCLUDE = 'wexample_symfony_seo.sitemap.exclude';
    public const string PARAMETER_SITEMAP_MAX_URLS = 'wexample_symfony_seo.sitemap.max_urls';
    public const string PARAMETER_FAVICON_ENABLED = 'wexample_symfony_seo.favicon.enabled';
    public const string PARAMETER_FAVICON_PATH = 'wexample_symfony_seo.favicon.path';
    public const string PARAMETER_FAVICON_SOURCE = 'wexample_symfony_seo.favicon.source';
    public const string PARAMETER_FAVICON_THEME_COLOR = 'wexample_symfony_seo.favicon.theme_color';
    public const string PARAMETER_REDIRECT_HOSTS = 'wexample_symfony_seo.redirect_hosts';
    public const string PARAMETER_STRUCTURED_DATA = 'wexample_symfony_seo.structured_data';
    public const string PARAMETER_STRUCTURED_DATA_PAGES = 'wexample_symfony_seo.structured_data_pages';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $this->loadConfig(
            __DIR__,
            $container
        );

        // Providers live in the other bundles and in the apps: the tag has to follow
        // the interface wherever it is implemented. An #[AutoconfigureTag] on the
        // interface itself is not read.
        $container
            ->registerForAutoconfiguration(RobotsProviderInterface::class)
            ->addTag(RobotsService::TAG_PROVIDER);
        $container
            ->registerForAutoconfiguration(SitemapProviderInterface::class)
            ->addTag(SitemapService::TAG_PROVIDER);
        // Implemented by symfony-translations, when installed: the paths of the
        // rules follow the language prefix of the urls.
        $container
            ->registerForAutoconfiguration(PathLocalizerInterface::class)
            ->addTag(PathLocalizerInterface::TAG);
        // Implemented by symfony-translations too: a described entity's fields
        // read in the visitor's language.
        $container
            ->registerForAutoconfiguration(EntityFieldReaderInterface::class)
            ->addTag(EntityFieldReaderInterface::TAG);

        $config = $this->processConfiguration(
            new Configuration(),
            $configs
        );

        $container->setParameter(self::PARAMETER_ROBOTS_ENABLED, $config['robots']['enabled']);
        $container->setParameter(self::PARAMETER_ROBOTS_DISALLOW_ALL, $config['robots']['disallow_all']);
        $container->setParameter(self::PARAMETER_ROBOTS_DISALLOW_QUERY, $config['robots']['disallow_query']);
        $container->setParameter(self::PARAMETER_ROBOTS_SITEMAPS, $config['robots']['sitemaps']);
        $container->setParameter(self::PARAMETER_ROBOTS_EXTRA, $config['robots']['extra']);

        $container->setParameter(self::PARAMETER_OPEN_GRAPH_ENABLED, $config['open_graph']['enabled']);
        $container->setParameter(self::PARAMETER_OPEN_GRAPH_IMAGE, $config['open_graph']['image']);
        $container->setParameter(self::PARAMETER_OPEN_GRAPH_SITE_NAME, $config['open_graph']['site_name']);

        $container->setParameter(self::PARAMETER_SITEMAP_ENABLED, $config['sitemap']['enabled']);
        $container->setParameter(self::PARAMETER_SITEMAP_EXCLUDE, $config['sitemap']['exclude']);
        $container->setParameter(self::PARAMETER_SITEMAP_MAX_URLS, $config['sitemap']['max_urls']);

        $container->setParameter(self::PARAMETER_REDIRECT_HOSTS, $config['redirect_hosts']);
        $container->setParameter(self::PARAMETER_STRUCTURED_DATA, $config['structured_data']);
        $container->setParameter(self::PARAMETER_STRUCTURED_DATA_PAGES, $config['structured_data_pages']);

        $container->setParameter(self::PARAMETER_FAVICON_ENABLED, $config['favicon']['enabled']);
        $container->setParameter(
            self::PARAMETER_FAVICON_PATH,
            $config['favicon']['path'] ?? __DIR__.'/../Resources/favicon/favicon.ico'
        );
        $container->setParameter(self::PARAMETER_FAVICON_SOURCE, $config['favicon']['source']);
        $container->setParameter(self::PARAMETER_FAVICON_THEME_COLOR, $config['favicon']['theme_color']);
    }
}
