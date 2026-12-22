<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Twig;

use Twig\FileExtensionEscapingStrategy;

/**
 * Twig autoescape strategy ("name" guessing) that never escapes `.md.twig` templates.
 *
 * It also answers `false` for a name the Markdown loader serves through a `.md.twig` variant. Since Twig 3.31 the
 * compiled class name includes the strategy of the requested name: the HTML name (`x.html.twig`) and the Markdown
 * source it is replaced with (`x.md.twig`) must give the same strategy, otherwise Twig loads a class that does not
 * match the one it requested and redeclares it.
 */
final class MarkdownAutoescape
{
    public function __construct(
        private readonly MarkdownTemplateLoader $loader,
    ) {
    }

    public function __invoke(string $name): string|false
    {
        if (str_ends_with($name, MarkdownTemplateLoader::MARKDOWN_SUFFIX) || $this->loader->exists($name)) {
            return false;
        }

        return FileExtensionEscapingStrategy::guess($name);
    }
}
