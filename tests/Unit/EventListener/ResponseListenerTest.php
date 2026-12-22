<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\Unit\EventListener;

use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownRenderer;
use Ecourty\MarkdownNegotiationBundle\EventListener\ResponseListener;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ResponseListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function bodiesWithoutContent(): iterable
    {
        yield 'empty (HEAD)' => [''];
        yield 'newline' => ["\n"];
        yield 'blanks' => ["  \n\t "];
    }

    #[DataProvider('bodiesWithoutContent')]
    public function testBodyWithoutContentIsNotConvertedButAdvertisesMarkdown(string $body): void
    {
        // The renderer is never reached with an empty body (HEAD): an uninitialised instance proves it.
        $renderer = (new \ReflectionClass(MarkdownRenderer::class))->newInstanceWithoutConstructor();
        $listener = new ResponseListener($renderer, true, new MarkdownUrlGenerator(true));

        $request = Request::create('/page.md', 'HEAD');
        $request->attributes->set(MarkdownContext::ATTRIBUTE, new MarkdownContext(true, 'main', true, null));
        $request->attributes->set(MarkdownContext::SUFFIX_ATTRIBUTE, true);
        $response = new Response($body, Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);

        $listener(new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        self::assertSame($body, (string) $response->getContent());
        self::assertStringStartsWith('text/markdown', (string) $response->headers->get('Content-Type'));
    }
}
