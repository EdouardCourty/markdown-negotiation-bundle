<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\EventListener;

use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownRenderer;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MediaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Eligible routes always get `Vary: Accept` (so caches keep both representations apart).
 * When Markdown was negotiated, a successful HTML response is replaced by its Markdown representation.
 */
final class ResponseListener
{
    private const TOKENS_HEADER = 'x-markdown-tokens';

    /** Rough average used to estimate the size of a document in tokens. */
    private const CHARACTERS_PER_TOKEN = 4;

    public function __construct(
        private readonly MarkdownRenderer $renderer,
        private readonly bool $linkHeader,
        private readonly MarkdownUrlGenerator $urlGenerator,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $context = $request->attributes->get(MarkdownContext::ATTRIBUTE);

        if (!$event->isMainRequest() || !$context instanceof MarkdownContext) {
            return;
        }

        $response = $event->getResponse();
        $viaSuffix = true === $request->attributes->get(MarkdownContext::SUFFIX_ATTRIBUTE);

        // A ".md" URL has a single representation: no Vary needed.
        if (!$viaSuffix) {
            $response->setVary('Accept', false);
        }

        if ($viaSuffix && $response->isRedirection()) {
            $this->keepRedirectOnMarkdownUrl($response, $request);

            return;
        }

        if (200 !== $response->getStatusCode() || $response->isEmpty()) {
            return;
        }

        $content = $response->getContent();
        if (!$context->active) {
            if ($this->linkHeader && \is_string($content) && $this->isHtml($response->headers->get('Content-Type'))) {
                $response->headers->set('Link', \sprintf('<%s>; rel="alternate"; type="%s"', $this->urlGenerator->generate($request), MediaType::MARKDOWN), false);
            }

            return;
        }

        if (false === $content) {
            return;
        }

        if ('' === trim($content)) {
            // HEAD, or a body with nothing but whitespace (no root element to extract): nothing to convert,
            // only advertise the representation that a GET would return.
            if ($this->isHtml($response->headers->get('Content-Type'))) {
                $response->headers->set('Content-Type', MediaType::MARKDOWN . '; charset=utf-8');
            }

            return;
        }

        if (true === $context->markdownTemplateRendered) {
            $markdown = $this->renderer->prepareMarkdownTemplateOutput($content, $context);
        } elseif ($this->isHtml($response->headers->get('Content-Type'))) {
            $markdown = $this->renderer->render($content, $request, $context);
        } else {
            return;
        }

        $response->setContent($markdown);
        $response->headers->set('Content-Type', MediaType::MARKDOWN . '; charset=utf-8');
        $response->headers->set(self::TOKENS_HEADER, (string) (int) ceil(mb_strlen($markdown) / self::CHARACTERS_PER_TOKEN));
        $response->headers->remove('Content-Length');
    }

    /**
     * A same-site redirect (e.g. a renamed slug) keeps the visitor on the Markdown URL.
     */
    private function keepRedirectOnMarkdownUrl(Response $response, Request $request): void
    {
        $location = $response->headers->get('Location');
        if (null === $location || '' === $location) {
            return;
        }

        $parts = parse_url($location);
        if (false === $parts || !isset($parts['path']) || (isset($parts['host']) && $parts['host'] !== $request->getHost()) || str_ends_with($parts['path'], MarkdownUrlGenerator::SUFFIX)) {
            return;
        }

        $target = (isset($parts['host']) ? ($parts['scheme'] ?? $request->getScheme()) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') : '')
            . MarkdownUrlGenerator::toMarkdownPath($parts['path'])
            . (isset($parts['query']) ? '?' . $parts['query'] : '');

        $response->headers->set('Location', $target);
    }

    private function isHtml(?string $contentType): bool
    {
        return null === $contentType || str_starts_with(mb_strtolower($contentType), MediaType::HTML);
    }
}
