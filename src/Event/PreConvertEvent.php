<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Event;

use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched before the HTML is analysed. Listeners may rewrite the HTML (pre-processing).
 */
final class PreConvertEvent extends Event
{
    public function __construct(
        private string $html,
        public readonly Request $request,
        public readonly MarkdownContext $context,
    ) {
    }

    public function getHtml(): string
    {
        return $this->html;
    }

    public function setHtml(string $html): void
    {
        $this->html = $html;
    }
}
