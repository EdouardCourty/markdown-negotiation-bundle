<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Negotiation;

use Symfony\Component\HttpFoundation\Request;

final class AcceptNegotiator
{
    /**
     * Markdown wins only when `text/markdown` is explicitly acceptable and ranks before `text/html`
     * (quality first, then order of appearance). A wildcard-only Accept keeps HTML, so browsers are never affected.
     */
    public function prefersMarkdown(Request $request): bool
    {
        $types = $request->getAcceptableContentTypes();

        $markdown = array_search(MediaType::MARKDOWN, $types, true);
        if (false === $markdown) {
            return false;
        }

        $html = array_search(MediaType::HTML, $types, true);

        return false === $html || $markdown < $html;
    }
}
