<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\Twig;

use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownConverterInterface;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use Ecourty\MarkdownNegotiationBundle\Twig\MarkdownRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class MarkdownRuntimeTest extends TestCase
{
    public function testEscapeNeutralisesMarkdownSyntax(): void
    {
        $runtime = $this->runtime(null);

        self::assertSame('\*a\* \_b\_ \[c\]\(d\) \# \`e\`', $runtime->escape('*a* _b_ [c](d) # `e`'));
        self::assertSame('', $runtime->escape(null));
    }

    public function testIsMarkdownDependsOnTheContext(): void
    {
        self::assertFalse($this->runtime(null)->isMarkdown());
        self::assertFalse($this->runtime(new MarkdownContext(false, 'main', true, null))->isMarkdown());
        self::assertTrue($this->runtime(new MarkdownContext(true, 'main', true, null))->isMarkdown());
    }

    public function testMetaIsOnlyCollectedInMarkdownMode(): void
    {
        $active = new MarkdownContext(true, 'main', true, null);
        $this->runtime($active)->addMeta(['a' => 1]);
        self::assertSame(['a' => 1], $active->meta);

        $inactive = new MarkdownContext(false, 'main', true, null);
        $this->runtime($inactive)->addMeta(['a' => 1]);
        self::assertSame([], $inactive->meta);
    }

    public function testAlternateUrlIsOnlyAvailableOnOptedInRoutes(): void
    {
        self::assertNull($this->runtime(null)->alternateUrl());
        self::assertSame('http://localhost/index.md', $this->runtime(new MarkdownContext(false, 'main', true, null))->alternateUrl());
    }

    public function testWrapRawEncodesTheMarkdown(): void
    {
        self::assertSame('<md-raw>a *b* &lt;c&gt; &amp;</md-raw>', $this->runtime(null)->wrapRaw('a *b* <c> &'));
    }

    private function runtime(?MarkdownContext $context): MarkdownRuntime
    {
        $stack = new RequestStack();
        $request = Request::create('http://localhost/');
        if (null !== $context) {
            $request->attributes->set(MarkdownContext::ATTRIBUTE, $context);
        }
        $stack->push($request);

        return new MarkdownRuntime($stack, new class implements MarkdownConverterInterface {
            public function convert(string $html): string
            {
                return $html;
            }
        }, new MarkdownUrlGenerator(true));
    }
}
