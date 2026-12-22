<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

/**
 * Result of the content-strategy pass over a rendered HTML page.
 */
final readonly class ExtractedContent
{
    /**
     * @param array<string, string> $meta front-matter data taken from <head> (title, url, lang, ...)
     * @param array<string, string> $raw  placeholder => raw Markdown emitted by `{% markdown_only %}` blocks
     */
    public function __construct(
        public string $html,
        public array $meta,
        public array $raw,
    ) {
    }
}
