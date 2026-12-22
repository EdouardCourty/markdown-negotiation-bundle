<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\Negotiation;

use Ecourty\MarkdownNegotiationBundle\Negotiation\AcceptNegotiator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class AcceptNegotiatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function testPrefersMarkdown(?string $accept, bool $expected): void
    {
        $request = Request::create('/');
        if (null !== $accept) {
            $request->headers->set('Accept', $accept);
        } else {
            $request->headers->remove('Accept');
        }

        self::assertSame($expected, (new AcceptNegotiator())->prefersMarkdown($request));
    }

    /**
     * @return iterable<string, array{string|null, bool}>
     */
    public static function cases(): iterable
    {
        yield 'markdown only' => ['text/markdown', true];
        yield 'markdown first' => ['text/markdown, text/html, */*', true];
        yield 'markdown with higher quality' => ['text/html;q=0.5, text/markdown', true];
        yield 'html first' => ['text/html, text/markdown', false];
        yield 'markdown with lower quality' => ['text/markdown;q=0.4, text/html', false];
        yield 'markdown refused' => ['text/markdown;q=0, text/html', false];
        yield 'browser' => ['text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', false];
        yield 'wildcard' => ['*/*', false];
        yield 'json' => ['application/json', false];
        yield 'none' => [null, false];
    }
}
