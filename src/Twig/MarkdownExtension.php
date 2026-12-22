<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class MarkdownExtension extends AbstractExtension
{
    public function getTokenParsers(): array
    {
        return [new FormatOnlyTokenParser(true), new FormatOnlyTokenParser(false)];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_markdown', [MarkdownRuntime::class, 'isMarkdown']),
            new TwigFunction('markdown_alternate_url', [MarkdownRuntime::class, 'alternateUrl']),
            new TwigFunction('md_meta', [MarkdownRuntime::class, 'addMeta']),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('md_escape', [MarkdownRuntime::class, 'escape']),
            new TwigFilter('html_to_markdown', [MarkdownRuntime::class, 'htmlToMarkdown'], ['is_safe' => ['all']]),
        ];
    }
}
