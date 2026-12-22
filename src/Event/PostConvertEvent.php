<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Event;

use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched with the final Markdown document (front-matter included), before caching.
 */
final class PostConvertEvent extends Event
{
    public function __construct(
        private string $markdown,
        public readonly Request $request,
        public readonly MarkdownContext $context,
    ) {
    }

    public function getMarkdown(): string
    {
        return $this->markdown;
    }

    public function setMarkdown(string $markdown): void
    {
        $this->markdown = $markdown;
    }
}
