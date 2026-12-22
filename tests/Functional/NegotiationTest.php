<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Functional;

use Ecourty\MarkdownNegotiationBundle\Tests\App\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class NegotiationTest extends WebTestCase
{
    private const BROWSER_ACCEPT = 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        restore_exception_handler();
    }

    public function testMarkdownIsServedWhenRequested(): void
    {
        $client = self::request('/page', 'text/markdown');
        $response = $client->getResponse();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/markdown; charset=utf-8', (string) $response->headers->get('Content-Type'));
        self::assertSame('Accept', $response->headers->get('Vary'));
        self::assertGreaterThan(0, (int) $response->headers->get('x-markdown-tokens'));
        self::assertNull($response->headers->get('Link'));
    }

    public function testFrontMatterIsBuiltFromHeadAndMdMeta(): void
    {
        $content = (string) self::request('/page', 'text/markdown')->getResponse()->getContent();

        self::assertStringStartsWith("---\n", $content);
        self::assertStringContainsString('title: \'My page\'', $content);
        self::assertStringContainsString("url: 'https://example.test/page'", $content);
        self::assertStringContainsString('lang: en', $content);
        self::assertStringContainsString("description: 'A description'", $content);
        self::assertStringContainsString("'og:type': article", $content);
        self::assertStringContainsString("tags:\n  - News\n  - Café\n", $content);
    }

    public function testContentStrategyDropsNoiseAndKeepsMarkedContent(): void
    {
        $content = (string) self::request('/page', 'text/markdown')->getResponse()->getContent();

        foreach (['Site header', 'Site footer', 'cookies', 'ignored block', 'aside block', 'pagination block', 'HTML only', 'icon'] as $dropped) {
            self::assertStringNotContainsString($dropped, $content, $dropped);
        }
        self::assertStringContainsString('# Title', $content);
        self::assertStringContainsString('Hello **world** with [a link](http://localhost/articles/x).', $content);
        self::assertStringContainsString('[Home](http://localhost/)', $content, 'data-md="keep" nav is kept');
        self::assertStringContainsString('kept nav', $content, 'keep_selectors');
        self::assertStringContainsString('Preamble *raw* _kept_ as-is', $content, 'markdown_only raw content is restored verbatim');
    }

    #[DataProvider('browserAccepts')]
    public function testHtmlStaysTheDefault(?string $accept): void
    {
        $client = self::request('/page', $accept);
        $response = $client->getResponse();

        self::assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        self::assertStringContainsString('<header>', (string) $response->getContent());
        self::assertStringContainsString('<p>HTML only</p>', (string) $response->getContent());
        self::assertStringNotContainsString('Preamble', (string) $response->getContent());
        self::assertSame('Accept', $response->headers->get('Vary'));
        self::assertStringContainsString('rel="alternate"; type="text/markdown"', (string) $response->headers->get('Link'));
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function browserAccepts(): iterable
    {
        yield 'browser' => [self::BROWSER_ACCEPT];
        yield 'wildcard' => ['*/*'];
        yield 'no header' => [null];
        yield 'html before markdown' => ['text/html, text/markdown'];
        yield 'markdown with lower quality' => ['text/markdown;q=0.5, text/html'];
    }

    public function testMarkdownWinsOverHtmlWhenRankedFirst(): void
    {
        foreach (['text/markdown, text/html, */*', 'text/html;q=0.8, text/markdown', 'text/markdown'] as $accept) {
            self::assertStringStartsWith('text/markdown', (string) self::request('/page', $accept)->getResponse()->headers->get('Content-Type'), $accept);
        }
    }

    public function testMarkdownSuffixServesMarkdownWithoutAcceptHeader(): void
    {
        $response = self::request('/page.md', null)->getResponse();
        $content = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/markdown; charset=utf-8', (string) $response->headers->get('Content-Type'));
        self::assertNull($response->headers->get('Vary'), 'a .md URL has one representation');
        self::assertStringContainsString('# Title', $content);
        self::assertStringStartsWith("---\n", $content);
    }

    public function testMarkdownSuffixOverridesABrowserAcceptHeader(): void
    {
        self::assertStringStartsWith('text/markdown', (string) self::request('/page.md', self::BROWSER_ACCEPT)->getResponse()->headers->get('Content-Type'));
    }

    public function testHeadRequestOnAMarkdownUrlDoesNotFail(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->request('HEAD', '/page.md');
        $response = $client->getResponse();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/markdown', (string) $response->headers->get('Content-Type'));
        self::assertSame('', (string) $response->getContent());
    }

    public function testIndexMdIsTheRoot(): void
    {
        $response = self::request('/index.md', null)->getResponse();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('# Mapped Markdown', (string) $response->getContent());
    }

    public function testMarkdownSuffixKeepsTheQueryString(): void
    {
        $client = self::request('/page.md?x=1&y=2', null);

        self::assertStringContainsString("url: 'https://example.test/page'", (string) $client->getResponse()->getContent());
        self::assertSame('x=1&y=2', $client->getRequest()->server->get('QUERY_STRING'));
    }

    public function testMarkdownSuffixOnARouteThatIsNotOptedInIs404(): void
    {
        foreach (['/plain.md', '/class/excluded.md', '/unknown.md', '/_profiler.md'] as $uri) {
            self::assertSame(404, self::request($uri, null)->getResponse()->getStatusCode(), $uri);
        }
        self::assertSame(200, self::request('/class/included.md', null)->getResponse()->getStatusCode());
    }

    public function testRedirectsStayOnTheMarkdownUrl(): void
    {
        $response = self::request('/old-page.md', null)->getResponse();

        self::assertSame(301, $response->getStatusCode());
        self::assertSame('/page.md?q=x', $response->headers->get('Location'));
    }

    public function testHtmlAdvertisesTheMarkdownUrl(): void
    {
        self::assertStringContainsString('<http://localhost/page.md>; rel="alternate"; type="text/markdown"', (string) self::request('/page', null)->getResponse()->headers->get('Link'));
        self::assertStringContainsString('<http://localhost/index.md>; rel="alternate"', (string) self::request('/', null)->getResponse()->headers->get('Link'));
    }

    public function testHeadLinkAlternateIsOnlyRenderedOnOptedInRoutes(): void
    {
        self::assertStringContainsString('<link rel="alternate" type="text/markdown" href="http://localhost/page.md">', (string) self::request('/page', null)->getResponse()->getContent());
        self::assertStringNotContainsString('rel="alternate"', (string) self::request('/plain', null)->getResponse()->getContent());
    }

    public function testRoutesWithoutAttributeAreNeverConverted(): void
    {
        $response = self::request('/plain', 'text/markdown')->getResponse();

        self::assertStringStartsWith('text/html', (string) $response->headers->get('Content-Type'));
        self::assertNull($response->headers->get('Vary'));
        self::assertNull($response->headers->get('Link'));
    }

    public function testClassLevelAttributeAndMethodLevelOptOut(): void
    {
        self::assertStringStartsWith('text/markdown', (string) self::request('/class/included', 'text/markdown')->getResponse()->headers->get('Content-Type'));
        self::assertStringStartsWith('text/html', (string) self::request('/class/excluded', 'text/markdown')->getResponse()->headers->get('Content-Type'));
    }

    public function testMarkdownTemplateReplacesHtmlTemplate(): void
    {
        $response = self::request('/article', 'text/markdown')->getResponse();
        $content = (string) $response->getContent();

        self::assertStringStartsWith('text/markdown', (string) $response->headers->get('Content-Type'));
        self::assertStringContainsString("---\ntitle: Article\nkind: md-template\n---\n", $content);
        self::assertStringContainsString('# Fish & \*Chips\*', $content, 'md_escape escapes syntax, autoescape is off');
        self::assertStringContainsString('Raw & unescaped: Fish & *Chips*', $content);
        self::assertStringNotContainsString('<main>', $content);

        self::assertStringContainsString('<h1>HTML article Fish &amp; *Chips*</h1>', (string) self::request('/article', null)->getResponse()->getContent());
    }

    public function testExplicitMappingTakesPrecedence(): void
    {
        self::assertStringContainsString('# Mapped Markdown', (string) self::request('/mapped', 'text/markdown')->getResponse()->getContent());
        self::assertStringContainsString('<h1>Mapped HTML</h1>', (string) self::request('/mapped', null)->getResponse()->getContent());
    }

    public function testPriorityMarkersReorderContent(): void
    {
        $content = (string) self::request('/priority', 'text/markdown')->getResponse()->getContent();

        $lines = array_values(array_filter(
            array_map('trim', explode("\n", $content)),
            static fn (string $line): bool => '' !== $line,
        ));

        self::assertSame(['# Title', 'High', 'Normal', 'Low'], \array_slice($lines, array_search('---', \array_slice($lines, 1), true) + 2));
    }

    public function testNonSuccessfulAndNonHtmlResponsesAreUntouched(): void
    {
        self::assertStringStartsWith('text/html', (string) self::request('/missing', 'text/markdown')->getResponse()->headers->get('Content-Type'));
        self::assertSame(404, self::request('/missing', 'text/markdown')->getResponse()->getStatusCode());
        self::assertSame(301, self::request('/redirect', 'text/markdown')->getResponse()->getStatusCode());
        self::assertStringStartsWith('application/json', (string) self::request('/json', 'text/markdown')->getResponse()->headers->get('Content-Type'));
    }

    public function testResultIsCachedAndServedFromCacheOnSecondRequest(): void
    {
        $first = (string) self::request('/page', 'text/markdown')->getResponse()->getContent();
        $second = (string) self::request('/page', 'text/markdown')->getResponse()->getContent();

        self::assertSame($first, $second);
    }

    private static function request(string $uri, ?string $accept): KernelBrowser
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $client->request('GET', $uri, server: null === $accept ? [] : ['HTTP_ACCEPT' => $accept]);

        return $client;
    }
}
