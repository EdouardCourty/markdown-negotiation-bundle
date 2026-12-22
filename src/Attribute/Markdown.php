<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Attribute;

/**
 * Opts a controller (class or method) in to Markdown content negotiation.
 *
 * Without this attribute (or a matching `paths` entry in the bundle configuration), a route
 * never serves Markdown.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class Markdown
{
    /**
     * @param bool        $enabled false excludes a method of an opted-in class
     * @param bool|null   $cache   null = use the bundle configuration
     * @param int|null    $ttl     cache lifetime in seconds, null = use the bundle configuration
     * @param string|null $root    CSS selector of the content root, null = use the bundle configuration
     */
    public function __construct(
        public bool $enabled = true,
        public ?bool $cache = null,
        public ?int $ttl = null,
        public ?string $root = null,
    ) {
    }
}
