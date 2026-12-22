<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

final class FormatOnlyTokenParser extends AbstractTokenParser
{
    public function __construct(private readonly bool $markdownOnly)
    {
    }

    public function parse(Token $token): Node
    {
        $stream = $this->parser->getStream();
        $stream->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse(fn (Token $end): bool => $end->test('end' . $this->getTag()), true);
        $stream->expect(Token::BLOCK_END_TYPE);

        $inMarkdownTemplate = str_ends_with($stream->getSourceContext()->getName(), MarkdownTemplateLoader::MARKDOWN_SUFFIX);

        return new FormatOnlyNode($body, $this->markdownOnly, $this->markdownOnly && !$inMarkdownTemplate, $token->getLine());
    }

    public function getTag(): string
    {
        return $this->markdownOnly ? 'markdown_only' : 'html_only';
    }
}
