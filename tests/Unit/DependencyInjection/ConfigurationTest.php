<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\DependencyInjection;

use Ecourty\MarkdownNegotiationBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), []);

        self::assertSame([], $config['paths']);
        self::assertSame([], $config['mappings']);
        self::assertSame('main', $config['root']);
        self::assertSame(Configuration::DEFAULT_REMOVE_TAGS, $config['remove_tags']);
        self::assertTrue($config['absolute_urls']);
        self::assertTrue($config['link_header']);
        self::assertSame(['enabled' => true, 'meta' => Configuration::DEFAULT_FRONT_MATTER_META], $config['front_matter']);
        self::assertSame(['enabled' => true, 'pool' => 'cache.app', 'ttl' => 3600], $config['cache']);
    }

    public function testRootNodeIsNamedMarkdownNegotiation(): void
    {
        $treeBuilder = (new Configuration())->getConfigTreeBuilder();

        self::assertSame('markdown_negotiation', $treeBuilder->buildTree()->getName());
    }

    public function testCacheAndFrontMatterCanBeDisabled(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'cache' => false,
            'front_matter' => false,
        ]]);

        self::assertSame(['enabled' => false, 'pool' => 'cache.app', 'ttl' => 3600], $config['cache']);
        self::assertSame(['enabled' => false, 'meta' => Configuration::DEFAULT_FRONT_MATTER_META], $config['front_matter']);
    }

    public function testEmptyRootIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        (new Processor())->processConfiguration(new Configuration(), [['root' => '']]);
    }
}
