<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

use League\HTMLToMarkdown\HtmlConverter;

final class LeagueMarkdownConverter implements MarkdownConverterInterface
{
    private readonly HtmlConverter $converter;

    public function __construct()
    {
        $this->converter = new HtmlConverter([
            'strip_tags' => true,
            'header_style' => 'atx',
            'hard_break' => true,
            'remove_nodes' => 'script style',
            'use_autolinks' => false,
        ]);
    }

    public function convert(string $html): string
    {
        return $this->converter->convert($html);
    }
}
