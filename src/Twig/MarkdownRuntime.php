<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Ecourty\MarkdownNegotiationBundle\Conversion\HtmlExtractor;
use Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownConverterInterface;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\RuntimeExtensionInterface;

final class MarkdownRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly MarkdownConverterInterface $converter,
        private readonly MarkdownUrlGenerator $urlGenerator,
    ) {
    }

    public function isMarkdown(): bool
    {
        $context = $this->context();

        return null !== $context && $context->active;
    }

    /**
     * URL of the Markdown representation of the current page, or null when the route is not opted in
     * (error pages, admin...). For `<link rel="alternate" type="text/markdown">`.
     */
    public function alternateUrl(): ?string
    {
        $request = $this->requestStack->getMainRequest();

        return null !== $request && $this->context() instanceof MarkdownContext ? $this->urlGenerator->generate($request) : null;
    }

    /**
     * Adds keys to the front-matter of the Markdown document (no-op in HTML mode).
     *
     * @param array<string, mixed> $meta
     */
    public function addMeta(array $meta): void
    {
        $context = $this->context();
        if (null !== $context && $context->active) {
            $context->meta = [...$context->meta, ...$meta];
        }
    }

    /**
     * Escapes the characters that would be interpreted as Markdown syntax in user-provided text.
     */
    public function escape(?string $text): string
    {
        return preg_replace('/([\\\\`*_{}\[\]<>()#+!|~])/', '\\\\$1', (string) $text) ?? '';
    }

    public function htmlToMarkdown(?string $html): string
    {
        return mb_trim($this->converter->convert((string) $html));
    }

    /**
     * Wraps raw Markdown emitted from an HTML template so the extractor can restore it untouched.
     */
    public function wrapRaw(string $markdown): string
    {
        return \sprintf('<%1$s>%2$s</%1$s>', HtmlExtractor::RAW_TAG, htmlspecialchars($markdown, \ENT_NOQUOTES | \ENT_SUBSTITUTE, 'UTF-8'));
    }

    private function context(): ?MarkdownContext
    {
        $context = $this->requestStack->getMainRequest()?->attributes->get(MarkdownContext::ATTRIBUTE);

        return $context instanceof MarkdownContext ? $context : null;
    }
}
