<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Error\LoaderError;
use Twig\Loader\LoaderInterface;
use Twig\Source;

/**
 * Serves `x.md.twig` in place of `x.html.twig` when Markdown was negotiated.
 *
 * Registered in front of the other Twig loaders. It only answers for names that have a Markdown variant, so
 * `render('x.html.twig')`, `{% extends %}` and `{% include %}` are all redirected transparently and the controller
 * context is untouched. The decision is taken on the FIRST template of the request (the main one): if it has no
 * Markdown variant, the whole request stays on HTML templates (and the HTML output is converted afterwards).
 */
final class MarkdownTemplateLoader implements LoaderInterface
{
    public const MARKDOWN_SUFFIX = '.md.twig';
    private const HTML_SUFFIX = '.html.twig';
    private const CACHE_KEY_PREFIX = 'markdown:';

    /**
     * @param array<string, string> $mappings HTML template => Markdown template
     */
    public function __construct(
        private readonly LoaderInterface $inner,
        private readonly RequestStack $requestStack,
        private readonly array $mappings,
    ) {
    }

    public function exists(string $name): bool
    {
        return null !== $this->resolve($name);
    }

    public function getSourceContext(string $name): Source
    {
        $markdownName = $this->resolveOrFail($name);
        $source = $this->inner->getSourceContext($markdownName);

        return new Source($source->getCode(), $markdownName, $source->getPath());
    }

    public function getCacheKey(string $name): string
    {
        $markdownName = $this->resolveOrFail($name);

        return self::CACHE_KEY_PREFIX . $this->inner->getCacheKey($markdownName);
    }

    public function isFresh(string $name, int $time): bool
    {
        $markdownName = $this->resolveOrFail($name);

        return $this->inner->isFresh($markdownName, $time);
    }

    private function resolveOrFail(string $name): string
    {
        return $this->resolve($name) ?? throw new LoaderError(\sprintf('Template "%s" has no Markdown variant.', $name));
    }

    /**
     * Returns the Markdown template name to serve for $name, or null to let the other loaders answer.
     */
    private function resolve(string $name): ?string
    {
        $context = $this->requestStack->getMainRequest()?->attributes->get(MarkdownContext::ATTRIBUTE);

        if (!$context instanceof MarkdownContext || !$context->active || false === $context->markdownTemplateRendered) {
            return null;
        }

        // A Markdown template asked by its own name (Twig recomputes the compiled class name from the source name,
        // which must therefore resolve to the same cache key as the HTML name it replaced).
        $candidate = str_ends_with($name, self::MARKDOWN_SUFFIX)
            ? $name
            : ($this->mappings[$name] ?? (str_ends_with($name, self::HTML_SUFFIX)
                ? mb_substr($name, 0, -mb_strlen(self::HTML_SUFFIX)) . self::MARKDOWN_SUFFIX
                : null));

        $found = null !== $candidate && $this->inner->exists($candidate) ? $candidate : null;

        // The very first template of the request decides the mode for the whole page.
        $context->markdownTemplateRendered ??= null !== $found;

        return $found;
    }
}
