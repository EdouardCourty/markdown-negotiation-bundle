<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\Negotiation;

use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class MarkdownUrlGeneratorTest extends TestCase
{
    public function testSuffixUrls(): void
    {
        $generator = new MarkdownUrlGenerator(true);

        self::assertSame('https://example.test/a/b.md', $generator->generate(Request::create('https://example.test/a/b')));
        self::assertSame('https://example.test/index.md', $generator->generate(Request::create('https://example.test/')));
        self::assertSame('https://example.test/docs/index.md', $generator->generate(Request::create('https://example.test/docs/')));
        self::assertSame('https://example.test/a.md?x=1&y=2', $generator->generate(Request::create('https://example.test/a?x=1&y=2')));
    }

    public function testWithoutSuffixTheUrlIsUnchanged(): void
    {
        self::assertSame('https://example.test/a?x=1', (new MarkdownUrlGenerator(false))->generate(Request::create('https://example.test/a?x=1')));
    }
}
