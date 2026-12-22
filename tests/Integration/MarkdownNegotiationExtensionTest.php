<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Integration;

use Ecourty\MarkdownNegotiationBundle\DependencyInjection\MarkdownNegotiationExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

final class MarkdownNegotiationExtensionTest extends TestCase
{
    public function testLoadWithEmptyConfiguration(): void
    {
        $container = new ContainerBuilder();
        $extension = new MarkdownNegotiationExtension();

        $extension->load([], $container);

        self::assertSame('markdown_negotiation', $extension->getAlias());
        self::assertSame('main', $container->getParameter('markdown_negotiation.root'));
        self::assertTrue($container->hasDefinition('markdown_negotiation.twig.loader'));
        self::assertTrue($container->getDefinition('markdown_negotiation.twig.loader')->hasTag('twig.loader'));

        $pool = $container->getDefinition('markdown_negotiation.renderer')->getArgument('$pool');
        self::assertInstanceOf(Reference::class, $pool);
        self::assertSame('cache.app', (string) $pool);
    }

    public function testCacheCanBeDisabled(): void
    {
        $container = new ContainerBuilder();

        (new MarkdownNegotiationExtension())->load([['cache' => false]], $container);

        self::assertNull($container->getDefinition('markdown_negotiation.renderer')->getArgument('$pool'));
    }

    public function testPrependsTwigAutoescapeService(): void
    {
        $container = new ContainerBuilder();

        (new MarkdownNegotiationExtension())->prepend($container);

        self::assertSame(
            ['autoescape_service' => 'markdown_negotiation.twig.autoescape', 'autoescape_service_method' => '__invoke'],
            $container->getExtensionConfig('twig')[0],
        );
    }
}
