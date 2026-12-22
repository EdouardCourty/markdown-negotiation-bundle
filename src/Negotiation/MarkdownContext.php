<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Negotiation;

/**
 * Per-request state, stored in the `_markdown` request attribute by the negotiation listener.
 *
 * `$active` tells whether Markdown was negotiated (decided BEFORE rendering, so Twig knows the mode).
 * A non-active context still marks the route as eligible (used to emit `Vary: Accept`).
 */
final class MarkdownContext
{
    public const ATTRIBUTE = '_markdown';

    /** Request attribute set when the Markdown representation was asked through a `.md` URL suffix. */
    public const SUFFIX_ATTRIBUTE = '_markdown_suffix';

    /**
     * Decided by the Twig loader on the first template of the request: true when the main template was served
     * from a `.md.twig` file (the whole page is then rendered in Markdown), false when it had no Markdown variant
     * (the HTML output is converted), null until a template is loaded.
     */
    public ?bool $markdownTemplateRendered = null;

    /** @var array<string, mixed> front-matter keys added through `md_meta()` */
    public array $meta = [];

    public function __construct(
        public readonly bool $active,
        public readonly string $root,
        public readonly bool $cache,
        public readonly ?int $ttl,
    ) {
    }
}
