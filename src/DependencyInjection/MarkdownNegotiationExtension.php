<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;

final class MarkdownNegotiationExtension extends Extension implements PrependExtensionInterface
{
    /** Bump when the output of the extraction/conversion pipeline changes. */
    private const REVISION = '1';

    public function prepend(ContainerBuilder $container): void
    {
        // Never escape `.md.twig` templates. Prepended, so an application-defined autoescape_service still wins.
        $container->prependExtensionConfig('twig', [
            'autoescape_service' => 'markdown_negotiation.twig.autoescape',
            'autoescape_service_method' => '__invoke',
        ]);
    }

    /**
     * @param array<mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        /** @var array{
         *     paths: list<string>, mappings: array<string, string>, root: string, remove_tags: list<string>,
         *     ignore_selectors: list<string>, keep_selectors: list<string>, absolute_urls: bool, suffix: bool, link_header: bool,
         *     front_matter: array{enabled: bool, meta: list<string>},
         *     cache: array{enabled: bool, pool: string, ttl: int}
         * } $config
         */
        $config = $this->processConfiguration(new Configuration(), $configs);

        foreach (['paths', 'mappings', 'root', 'remove_tags', 'ignore_selectors', 'keep_selectors', 'absolute_urls', 'suffix', 'link_header'] as $key) {
            $container->setParameter('markdown_negotiation.' . $key, $config[$key]);
        }
        // Invalidates cached documents when the extraction/conversion configuration (or the bundle) changes.
        $container->setParameter('markdown_negotiation.fingerprint', hash('xxh3', json_encode($config, \JSON_THROW_ON_ERROR) . self::REVISION));
        $container->setParameter('markdown_negotiation.front_matter.enabled', $config['front_matter']['enabled']);
        $container->setParameter('markdown_negotiation.front_matter.meta', $config['front_matter']['meta']);
        $container->setParameter('markdown_negotiation.cache.enabled', $config['cache']['enabled']);
        $container->setParameter('markdown_negotiation.cache.ttl', $config['cache']['ttl']);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.php');

        if ($config['cache']['enabled']) {
            $container->getDefinition('markdown_negotiation.renderer')->setArgument('$pool', new Reference($config['cache']['pool']));
        }
    }

    public function getAlias(): string
    {
        return 'markdown_negotiation';
    }
}
