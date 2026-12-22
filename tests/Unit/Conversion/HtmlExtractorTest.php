<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\Conversion;

use Ecourty\MarkdownNegotiationBundle\Conversion\HtmlExtractor;
use PHPUnit\Framework\TestCase;

final class HtmlExtractorTest extends TestCase
{
    public function testFallsBackToBodyWhenRootIsMissing(): void
    {
        $result = $this->extractor()->extract('<html><body><p>Hello</p><footer>f</footer></body></html>', 'main', 'https://example.test/a/b');

        self::assertStringContainsString('<p>Hello</p>', $result->html);
    }

    public function testDataMdRootOverridesTheConfiguredRoot(): void
    {
        $html = '<body><main><p>Main</p></main><section data-md-root><p>Custom</p></section></body>';
        $result = $this->extractor()->extract($html, 'main', 'https://example.test/');

        self::assertStringContainsString('Custom', $result->html);
        self::assertStringNotContainsString('Main', $result->html);
    }

    public function testRelativeUrlsBecomeAbsolute(): void
    {
        $html = '<main><a href="/x">a</a><a href="y">b</a><a href="#z">c</a><a href="mailto:a@b.c">d</a><a href="//cdn.test/q">e</a><img src="/i.png"></main>';
        $result = $this->extractor()->extract($html, 'main', 'https://example.test:8443/dir/page');

        self::assertStringContainsString('href="https://example.test:8443/x"', $result->html);
        self::assertStringContainsString('href="https://example.test:8443/dir/y"', $result->html);
        self::assertStringContainsString('href="#z"', $result->html);
        self::assertStringContainsString('href="mailto:a@b.c"', $result->html);
        self::assertStringContainsString('href="https://cdn.test/q"', $result->html);
        self::assertStringContainsString('src="https://example.test:8443/i.png"', $result->html);
    }

    public function testIgnoreAlwaysWinsOverKeep(): void
    {
        $result = $this->extractor()->extract('<main><nav data-md="keep" data-md-x>kept</nav><p data-md="keep" data-md-y>stay</p><div data-md="ignore" class="keep-me">gone</div></main>', 'main', 'https://example.test/');

        self::assertStringContainsString('kept', $result->html);
        self::assertStringContainsString('stay', $result->html);
        self::assertStringNotContainsString('gone', $result->html);
    }

    public function testMetaFromHead(): void
    {
        $html = '<html lang="en"><head><title> T </title><meta name="description" content="D"><meta property="og:image" content="I"><link rel="canonical" href="https://c.test/"></head><body><main></main></body></html>';
        $result = $this->extractor(['description', 'og:image'])->extract($html, 'main', 'https://example.test/page');

        self::assertSame(['title' => 'T', 'url' => 'https://c.test/', 'lang' => 'en', 'description' => 'D', 'og:image' => 'I'], $result->meta);
    }

    public function testMetaFallsBackToPageUrl(): void
    {
        $result = $this->extractor()->extract('<main>x</main>', 'main', 'https://example.test/page');

        self::assertSame(['url' => 'https://example.test/page'], $result->meta);
    }

    public function testRawBlocksAreExtractedAsPlaceholders(): void
    {
        $result = $this->extractor()->extract('<main><md-raw>a *b* &amp; &lt;c&gt;</md-raw></main>', 'main', 'https://example.test/');

        self::assertSame(['@@MDRAW0@@' => 'a *b* & <c>'], $result->raw);
        self::assertStringContainsString('@@MDRAW0@@', $result->html);
    }

    public function testHiddenAndAriaHiddenElementsAreDropped(): void
    {
        $result = $this->extractor()->extract('<main><p hidden>h</p><span aria-hidden="true">i</span><p>shown</p></main>', 'main', 'https://example.test/');

        self::assertStringNotContainsString('>h<', $result->html);
        self::assertStringNotContainsString('>i<', $result->html);
        self::assertStringContainsString('shown', $result->html);
    }

    public function testWhitespaceIsCollapsedAndEdgesTrimmed(): void
    {
        $result = $this->extractor()->extract("<main><h1>\n   Title   </h1><p>a\n\n   b  <a href=\"/x\"> link </a></p></main>", 'main', 'https://example.test/');

        self::assertStringContainsString('<h1>Title</h1>', $result->html);
        self::assertStringContainsString('<p>a b <a href="https://example.test/x">link</a></p>', $result->html);
    }

    public function testPreMarkedContentKeepsItsNewlinesAsLineBreaks(): void
    {
        $result = $this->extractor()->extract("<main><div data-md=\"pre\">line 1\nline 2\n\nline 4</div></main>", 'main', 'https://example.test/');

        self::assertStringContainsString('line 1<br>line 2<br><br>line 4', $result->html);
    }

    public function testBlockLinksAreMovedOntoTheirHeading(): void
    {
        $result = $this->extractor()->extract('<main><a href="/card"><div><h3>Card</h3><p>Text</p></div></a><a href="/flat"><div>One <span>two</span></div></a></main>', 'main', 'https://example.test/');

        self::assertStringContainsString('<h3><a href="https://example.test/card">Card</a></h3>', $result->html);
        self::assertStringContainsString('<p>Text</p>', $result->html);
        self::assertStringContainsString('<a href="https://example.test/flat">One two</a>', $result->html);
    }

    /**
     * @param list<string> $meta
     */
    private function extractor(array $meta = []): HtmlExtractor
    {
        return new HtmlExtractor(['nav', 'form', 'script'], ['.nope'], ['.keep-me'], true, $meta);
    }
}
