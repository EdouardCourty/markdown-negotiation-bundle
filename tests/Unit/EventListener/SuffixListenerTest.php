<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\EventListener;

use Ecourty\MarkdownNegotiationBundle\EventListener\SuffixListener;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;

final class SuffixListenerTest extends TestCase
{
    #[DataProvider('rewrites')]
    public function testSuffixIsStrippedBeforeRouting(string $uri, string $expectedPath, string $expectedQuery): void
    {
        $request = Request::create($uri);
        $this->dispatch(new SuffixListener(true), $request);

        self::assertSame($expectedPath, $request->getPathInfo());
        self::assertSame($expectedQuery, (string) $request->getQueryString());
        self::assertSame('text/markdown', $request->headers->get('Accept'));
        self::assertTrue($request->attributes->get(MarkdownContext::SUFFIX_ATTRIBUTE));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function rewrites(): iterable
    {
        yield 'page' => ['/articles/hello-world.md', '/articles/hello-world', ''];
        yield 'nested' => ['/a/b/c.md', '/a/b/c', ''];
        yield 'index' => ['/index.md', '/', ''];
        yield 'directory index' => ['/docs/index.md', '/docs/', ''];
        yield 'query string' => ['/page.md?x=1&y=2', '/page', 'x=1&y=2'];
        yield 'dots in the name' => ['/v1.2/notes.md', '/v1.2/notes', ''];
    }

    #[DataProvider('untouched')]
    public function testOtherRequestsAreLeftAlone(string $method, string $uri, bool $enabled): void
    {
        $request = Request::create($uri, $method);
        $this->dispatch(new SuffixListener($enabled), $request);

        self::assertSame(parse_url($uri, \PHP_URL_PATH), $request->getPathInfo());
        self::assertFalse($request->attributes->has(MarkdownContext::SUFFIX_ATTRIBUTE));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function untouched(): iterable
    {
        yield 'no suffix' => ['GET', '/page', true];
        yield 'bare .md' => ['GET', '/.md', true];
        yield 'other extension' => ['GET', '/sitemap.xml', true];
        yield 'md in the middle' => ['GET', '/a.md/b', true];
        yield 'POST' => ['POST', '/page.md', true];
        yield 'disabled' => ['GET', '/page.md', false];
    }

    public function testSubRequestsAreIgnored(): void
    {
        $request = Request::create('/page.md');
        (new SuffixListener(true))(new RequestEvent($this->createStub(KernelInterface::class), $request, HttpKernelInterface::SUB_REQUEST));

        self::assertSame('/page.md', $request->getPathInfo());
    }

    private function dispatch(SuffixListener $listener, Request $request): void
    {
        $listener(new RequestEvent($this->createStub(KernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));
    }
}
