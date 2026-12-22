<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\CaptureNode;
use Twig\Node\Node;

/**
 * `{% markdown_only %}` / `{% html_only %}`: renders its body in one format only.
 *
 * In an HTML template, markdown_only content is captured and wrapped in a marker so the HTML -> Markdown
 * conversion restores it verbatim. In a `.md.twig` template it is emitted as is.
 */
#[YieldReady]
final class FormatOnlyNode extends Node
{
    public function __construct(Node $body, bool $markdownOnly, bool $wrapRaw, int $line)
    {
        parent::__construct(['body' => $body], ['markdown_only' => $markdownOnly, 'wrap_raw' => $wrapRaw], $line);
    }

    public function compile(Compiler $compiler): void
    {
        $runtime = '$this->env->getRuntime(\\' . MarkdownRuntime::class . '::class)';
        $negation = $this->getAttribute('markdown_only') ? '' : '!';

        $compiler
            ->addDebugInfo($this)
            ->write(\sprintf("if (%s%s->isMarkdown()) {\n", $negation, $runtime))
            ->indent();

        if ($this->getAttribute('wrap_raw')) {
            $capture = new CaptureNode($this->getNode('body'), $this->getTemplateLine());
            $capture->setAttribute('raw', true);

            $compiler
                ->write('$markdownRaw = ')
                ->subcompile($capture)
                ->write("\n")
                ->write($compiler->getEnvironment()->useYield() ? 'yield ' : 'echo ')
                ->raw($runtime . "->wrapRaw(\$markdownRaw);\n");
        } else {
            $compiler->subcompile($this->getNode('body'));
        }

        $compiler
            ->outdent()
            ->write("}\n");
    }
}
