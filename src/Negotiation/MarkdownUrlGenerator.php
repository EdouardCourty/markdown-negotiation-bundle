<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Negotiation;

use Symfony\Component\HttpFoundation\Request;

/**
 * Absolute URL of the Markdown representation of a request: the `.md` URL when the suffix is enabled
 * (`/index.md` for `/`), the very same URL otherwise (Markdown is then negotiated with `Accept`).
 */
final class MarkdownUrlGenerator
{
    public const SUFFIX = '.md';

    /** File name standing for a directory: "/docs/" is served at "/docs/index.md". */
    public const INDEX = 'index';

    public function __construct(private readonly bool $suffix)
    {
    }

    public function generate(Request $request): string
    {
        if (!$this->suffix) {
            return $request->getUri();
        }

        $path = $request->getPathInfo();
        $query = $request->getQueryString();

        return $request->getSchemeAndHttpHost() . $request->getBaseUrl() . self::toMarkdownPath($path) . (null !== $query && '' !== $query ? '?' . $query : '');
    }

    public static function toMarkdownPath(string $path): string
    {
        return (str_ends_with($path, '/') ? $path . self::INDEX : $path) . self::SUFFIX;
    }
}
