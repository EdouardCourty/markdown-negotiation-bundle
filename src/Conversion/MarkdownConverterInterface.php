<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

/**
 * Converts an HTML fragment to Markdown. Implement it to plug another converter.
 */
interface MarkdownConverterInterface
{
    public function convert(string $html): string;
}
