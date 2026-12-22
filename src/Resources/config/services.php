<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Ecourty\MarkdownNegotiationBundle\Conversion\FrontMatterBuilder;
use Ecourty\MarkdownNegotiationBundle\Conversion\HtmlExtractor;
use Ecourty\MarkdownNegotiationBundle\Conversion\LeagueMarkdownConverter;
use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownConverterInterface;
use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownRenderer;
use Ecourty\MarkdownNegotiationBundle\EventListener\NegotiationListener;
use Ecourty\MarkdownNegotiationBundle\EventListener\ResponseListener;
use Ecourty\MarkdownNegotiationBundle\EventListener\SuffixListener;
use Ecourty\MarkdownNegotiationBundle\Negotiation\AcceptNegotiator;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use Ecourty\MarkdownNegotiationBundle\Twig\MarkdownAutoescape;
use Ecourty\MarkdownNegotiationBundle\Twig\MarkdownExtension;
use Ecourty\MarkdownNegotiationBundle\Twig\MarkdownRuntime;
use Ecourty\MarkdownNegotiationBundle\Twig\MarkdownTemplateLoader;

// Services are wired explicitly on purpose: no autowire()/autoconfigure() defaults.
// The renderer's "$pool" argument is set by MarkdownNegotiationExtension (depends on the cache configuration).
return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('markdown_negotiation.negotiator', AcceptNegotiator::class);

    $services->set('markdown_negotiation.url_generator', MarkdownUrlGenerator::class)
        ->args(['$suffix' => param('markdown_negotiation.suffix')]);

    $services->set('markdown_negotiation.converter.league', LeagueMarkdownConverter::class);
    $services->alias(MarkdownConverterInterface::class, 'markdown_negotiation.converter.league');

    $services->set('markdown_negotiation.front_matter_builder', FrontMatterBuilder::class);

    $services->set('markdown_negotiation.html_extractor', HtmlExtractor::class)
        ->args([
            '$removeTags' => param('markdown_negotiation.remove_tags'),
            '$ignoreSelectors' => param('markdown_negotiation.ignore_selectors'),
            '$keepSelectors' => param('markdown_negotiation.keep_selectors'),
            '$absoluteUrls' => param('markdown_negotiation.absolute_urls'),
            '$frontMatterMeta' => param('markdown_negotiation.front_matter.meta'),
        ]);

    $services->set('markdown_negotiation.renderer', MarkdownRenderer::class)
        ->args([
            '$extractor' => service('markdown_negotiation.html_extractor'),
            '$converter' => service(MarkdownConverterInterface::class),
            '$frontMatter' => service('markdown_negotiation.front_matter_builder'),
            '$dispatcher' => service('event_dispatcher'),
            '$frontMatterEnabled' => param('markdown_negotiation.front_matter.enabled'),
            '$pool' => null,
            '$defaultTtl' => param('markdown_negotiation.cache.ttl'),
            '$fingerprint' => param('markdown_negotiation.fingerprint'),
        ]);

    $services->set('markdown_negotiation.listener.suffix', SuffixListener::class)
        ->args(['$enabled' => param('markdown_negotiation.suffix')])
        // Before the router (32): the ".md" suffix must be gone when the route is matched.
        ->tag('kernel.event_listener', ['event' => 'kernel.request', 'priority' => 40]);

    $services->set('markdown_negotiation.listener.negotiation', NegotiationListener::class)
        ->args([
            '$negotiator' => service('markdown_negotiation.negotiator'),
            '$paths' => param('markdown_negotiation.paths'),
            '$defaultRoot' => param('markdown_negotiation.root'),
            '$defaultCache' => param('markdown_negotiation.cache.enabled'),
        ])
        ->tag('kernel.event_listener', ['event' => 'kernel.controller', 'priority' => 10]);

    $services->set('markdown_negotiation.listener.response', ResponseListener::class)
        ->args([
            '$renderer' => service('markdown_negotiation.renderer'),
            '$linkHeader' => param('markdown_negotiation.link_header'),
            '$urlGenerator' => service('markdown_negotiation.url_generator'),
        ])
        ->tag('kernel.event_listener', ['event' => 'kernel.response', 'priority' => -10]);

    $services->set('markdown_negotiation.twig.loader', MarkdownTemplateLoader::class)
        ->args([
            '$inner' => service('twig.loader.native_filesystem'),
            '$requestStack' => service('request_stack'),
            '$mappings' => param('markdown_negotiation.mappings'),
        ])
        ->tag('twig.loader', ['priority' => 100]);

    $services->set('markdown_negotiation.twig.extension', MarkdownExtension::class)
        ->tag('twig.extension');

    $services->set('markdown_negotiation.twig.runtime', MarkdownRuntime::class)
        ->args([
            '$requestStack' => service('request_stack'),
            '$converter' => service(MarkdownConverterInterface::class),
            '$urlGenerator' => service('markdown_negotiation.url_generator'),
        ])
        ->tag('twig.runtime');

    $services->set('markdown_negotiation.twig.autoescape', MarkdownAutoescape::class)
        ->args(['$loader' => service('markdown_negotiation.twig.loader')]);
};
