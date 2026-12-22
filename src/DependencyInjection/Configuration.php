<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public const DEFAULT_REMOVE_TAGS = [
        'script', 'style', 'noscript', 'template', 'svg', 'iframe', 'canvas',
        'form', 'button', 'input', 'select', 'textarea', 'dialog', 'nav', 'aside',
    ];

    public const DEFAULT_FRONT_MATTER_META = ['description', 'og:image', 'og:type'];

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('markdown_negotiation');
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->arrayNode('paths')
                    ->info('Regular expressions (matched against the path info) opting routes in without the #[Markdown] attribute.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('mappings')
                    ->info('Explicit HTML template => Markdown template table. Takes precedence over the "x.html.twig" => "x.md.twig" convention.')
                    ->useAttributeAsKey('html')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->scalarNode('root')
                    ->info('CSS selector of the content root. Everything outside is dropped (header, footer...). Falls back to <body>.')
                    ->defaultValue('main')
                    ->cannotBeEmpty()
                ->end()
                ->arrayNode('remove_tags')
                    ->info('Tags removed from the content root (unless marked data-md="keep").')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue(self::DEFAULT_REMOVE_TAGS)
                ->end()
                ->arrayNode('ignore_selectors')
                    ->info('CSS selectors of elements removed from the output.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('keep_selectors')
                    ->info('CSS selectors of elements kept even when matching remove_tags / ignore_selectors.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue([])
                ->end()
                ->booleanNode('absolute_urls')
                    ->info('Rewrite relative href/src attributes as absolute URLs.')
                    ->defaultTrue()
                ->end()
                ->booleanNode('suffix')
                    ->info('Also serve the Markdown representation at "<url>.md" ("/index.md" for "/", "/docs/index.md" for "/docs/"). Opted-in routes only, 404 elsewhere.')
                    ->defaultTrue()
                ->end()
                ->booleanNode('link_header')
                    ->info('Advertise the Markdown alternate with a Link header on HTML responses of opted-in routes.')
                    ->defaultTrue()
                ->end()
                ->arrayNode('front_matter')
                    ->addDefaultsIfNotSet()
                    ->canBeDisabled()
                    ->children()
                        ->arrayNode('meta')
                            ->info('<meta> names/properties copied into the front-matter (title, url, lang are always added).')
                            ->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue(self::DEFAULT_FRONT_MATTER_META)
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('cache')
                    ->addDefaultsIfNotSet()
                    ->canBeDisabled()
                    ->children()
                        ->scalarNode('pool')
                            ->info('Service id of a PSR-6 cache pool.')
                            ->defaultValue('cache.app')
                            ->cannotBeEmpty()
                        ->end()
                        ->integerNode('ttl')->min(0)->defaultValue(3600)->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
