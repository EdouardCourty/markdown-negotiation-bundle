<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

use Symfony\Component\CssSelector\CssSelectorConverter;

/**
 * Applies the content strategy to a rendered HTML page:
 * picks the root, drops noise, reorders by priority, collects raw Markdown blocks and <head> metadata.
 *
 * HTML markers understood inside the page:
 *  - data-md="ignore"           element removed
 *  - data-md="keep"             element kept even if its tag/selector is removed by configuration
 *  - data-md="pre"              white-space: pre-wrap content (addresses, plain-text notes): its newlines become line breaks
 *  - data-md-priority="high"    element moved right after the first top-level block holding the <h1>
 *  - data-md-priority="low"     element moved to the end of the document
 *  - data-md-root               element used as content root (first one wins)
 */
final class HtmlExtractor
{
    public const RAW_TAG = 'md-raw';

    private const MARKER = 'data-md';
    private const PRIORITY_MARKER = 'data-md-priority';
    private const ROOT_MARKER = 'data-md-root';

    private const IGNORE = 'ignore';
    private const KEEP = 'keep';
    private const PRE = 'pre';
    private const HIGH = 'high';
    private const LOW = 'low';

    private readonly CssSelectorConverter $css;

    /**
     * @param list<string> $removeTags
     * @param list<string> $ignoreSelectors
     * @param list<string> $keepSelectors
     * @param list<string> $frontMatterMeta
     */
    public function __construct(
        private readonly array $removeTags,
        private readonly array $ignoreSelectors,
        private readonly array $keepSelectors,
        private readonly bool $absoluteUrls,
        private readonly array $frontMatterMeta,
    ) {
        $this->css = new CssSelectorConverter();
    }

    public function extract(string $html, string $rootSelector, string $pageUrl): ExtractedContent
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html, \LIBXML_NOERROR | \LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);

        $meta = $this->extractMeta($xpath, $pageUrl);
        $root = $this->findRoot($xpath, $rootSelector);

        $this->markKept($xpath, $root);
        $this->removeNoise($xpath, $root);
        $raw = $this->collectRaw($xpath, $root, $document);
        $this->applyPriority($xpath, $root);
        $this->flattenBlockLinks($xpath, $root, $document);
        $this->collapseWhitespace($xpath, $root, $document);

        if ($this->absoluteUrls) {
            $this->absolutize($xpath, $root, $pageUrl);
        }

        $content = '';
        foreach ($root->childNodes as $child) {
            $content .= $document->saveHTML($child);
        }

        return new ExtractedContent($content, $meta, $raw);
    }

    /**
     * @return array<string, string>
     */
    private function extractMeta(\DOMXPath $xpath, string $pageUrl): array
    {
        $meta = [];

        $title = mb_trim($this->firstText($xpath, '//head/title'));
        if ('' !== $title) {
            $meta['title'] = $title;
        }

        $canonical = mb_trim($this->firstText($xpath, "//head/link[@rel='canonical']/@href"));
        $meta['url'] = '' !== $canonical ? $canonical : $pageUrl;

        $lang = mb_trim($this->firstText($xpath, '/html/@lang'));
        if ('' !== $lang) {
            $meta['lang'] = $lang;
        }

        foreach ($this->frontMatterMeta as $name) {
            $quoted = $this->xpathLiteral($name);
            $value = mb_trim($this->firstText($xpath, \sprintf('//head/meta[@name=%1$s or @property=%1$s]/@content', $quoted)));
            if ('' !== $value) {
                $meta[$name] = $value;
            }
        }

        return $meta;
    }

    private function findRoot(\DOMXPath $xpath, string $selector): \DOMElement
    {
        $candidates = [
            '//*[@' . self::ROOT_MARKER . ']',
            $this->css->toXPath($selector),
            '//body',
        ];

        foreach ($candidates as $query) {
            $node = $this->elements($xpath, $query)[0] ?? null;
            if (null !== $node) {
                return $node;
            }
        }

        return $xpath->document->documentElement ?? throw new \LogicException('The HTML document has no root element.');
    }

    private function markKept(\DOMXPath $xpath, \DOMElement $root): void
    {
        foreach ($this->keepSelectors as $selector) {
            foreach ($this->queryWithin($xpath, $root, $selector) as $node) {
                if (self::IGNORE !== $node->getAttribute(self::MARKER)) {
                    $node->setAttribute(self::MARKER, self::KEEP);
                }
            }
        }
    }

    private function removeNoise(\DOMXPath $xpath, \DOMElement $root): void
    {
        $toRemove = [];

        foreach ($this->removeTags as $tag) {
            $toRemove = [...$toRemove, ...$this->elements($xpath, './/' . $tag, $root)];
        }
        foreach ($this->ignoreSelectors as $selector) {
            $toRemove = [...$toRemove, ...$this->queryWithin($xpath, $root, $selector)];
        }
        $toRemove = [...$toRemove, ...$this->elements($xpath, ".//*[@hidden or @aria-hidden='true']", $root)];

        foreach ($toRemove as $node) {
            if (self::KEEP !== $node->getAttribute(self::MARKER)) {
                $node->parentNode?->removeChild($node);
            }
        }

        // Explicit ignore always wins, even over "keep".
        foreach ($this->elements($xpath, './/*' . $this->marked(self::MARKER, self::IGNORE), $root) as $node) {
            $node->parentNode?->removeChild($node);
        }
    }

    /**
     * @return array<string, string>
     */
    private function collectRaw(\DOMXPath $xpath, \DOMElement $root, \DOMDocument $document): array
    {
        $raw = [];
        $index = 0;

        foreach ($this->elements($xpath, './/' . self::RAW_TAG, $root) as $node) {
            $placeholder = \sprintf('@@MDRAW%d@@', $index++);
            $raw[$placeholder] = $node->textContent;

            $node->parentNode?->replaceChild($document->createElement('p', $placeholder), $node);
        }

        return $raw;
    }

    private function applyPriority(\DOMXPath $xpath, \DOMElement $root): void
    {
        $high = $this->elements($xpath, './/*' . $this->marked(self::PRIORITY_MARKER, self::HIGH), $root);
        $low = $this->elements($xpath, './/*' . $this->marked(self::PRIORITY_MARKER, self::LOW), $root);

        if ([] !== $high) {
            $anchor = $this->topLevelBlockOfFirstHeading($xpath, $root);
            foreach (array_reverse($high) as $node) {
                if ($node !== $anchor) {
                    $root->insertBefore($node, null !== $anchor ? $anchor->nextSibling : $root->firstChild);
                }
            }
        }

        foreach ($low as $node) {
            $root->appendChild($node);
        }
    }

    private function topLevelBlockOfFirstHeading(\DOMXPath $xpath, \DOMElement $root): ?\DOMNode
    {
        $heading = $this->elements($xpath, './/h1', $root)[0] ?? null;
        $block = $heading;
        while (null !== $block && $block->parentNode !== $root) {
            $block = $block->parentNode;
        }

        return $block;
    }

    /**
     * Markdown links cannot wrap blocks (cards: `<a><h3>..</h3><p>..</p></a>`). The link is moved onto the first
     * heading when there is one, otherwise the link is flattened to its text.
     */
    private function flattenBlockLinks(\DOMXPath $xpath, \DOMElement $root, \DOMDocument $document): void
    {
        $blocks = './/h1 or .//h2 or .//h3 or .//h4 or .//h5 or .//h6 or .//p or .//div or .//ul or .//ol or .//li or .//table';

        foreach ($this->elements($xpath, \sprintf('.//a[@href][%s]', $blocks), $root) as $anchor) {
            $heading = $this->elements($xpath, './/h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6', $anchor)[0] ?? null;

            if (null === $heading) {
                $anchor->textContent = mb_trim((string) preg_replace('/\s+/u', ' ', $anchor->textContent));

                continue;
            }

            $link = $document->createElement('a');
            $link->setAttribute('href', $anchor->getAttribute('href'));
            while (null !== $heading->firstChild) {
                $link->appendChild($heading->firstChild);
            }
            $heading->appendChild($link);

            while (null !== $anchor->firstChild) {
                $anchor->parentNode?->insertBefore($anchor->firstChild, $anchor);
            }
            $anchor->parentNode?->removeChild($anchor);
        }
    }

    /**
     * Collapses runs of whitespace the way a browser renders them, trims the edges of inline/block containers, and
     * turns the newlines of elements marked `data-md="pre"` (white-space: pre-wrap content such as addresses) into <br>.
     * <pre> and <code> are left alone.
     */
    private function collapseWhitespace(\DOMXPath $xpath, \DOMElement $root, \DOMDocument $document): void
    {
        foreach ($xpath->query('.//*' . $this->marked(self::MARKER, self::PRE) . '//text()', $root) ?: [] as $text) {
            if ($text instanceof \DOMText && str_contains($text->nodeValue ?? '', "\n")) {
                $lines = explode("\n", str_replace("\r\n", "\n", $text->nodeValue ?? ''));
                $parent = $text->parentNode;
                foreach ($lines as $index => $line) {
                    if ($index > 0) {
                        $parent?->insertBefore($document->createElement('br'), $text);
                    }
                    $parent?->insertBefore($document->createTextNode($line), $text);
                }
                $parent?->removeChild($text);
            }
        }

        foreach ($xpath->query(\sprintf('.//text()[not(ancestor::pre) and not(ancestor::code) and not(ancestor::*%s)]', $this->marked(self::MARKER, self::PRE)), $root) ?: [] as $text) {
            if ($text instanceof \DOMText) {
                $text->nodeValue = (string) preg_replace('/\s+/u', ' ', $text->nodeValue ?? '');
            }
        }

        foreach ($this->elements($xpath, './/a | .//li | .//p | .//h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6 | .//td | .//th | .//dt | .//dd | .//blockquote | .//figcaption', $root) as $element) {
            $first = $this->node($xpath, '(.//text())[1]', $element);
            $last = $this->node($xpath, '(.//text())[last()]', $element);
            if ($first instanceof \DOMText && !$this->insidePreserved($first)) {
                $first->nodeValue = mb_ltrim($first->nodeValue ?? '');
            }
            if ($last instanceof \DOMText && !$this->insidePreserved($last)) {
                $last->nodeValue = mb_rtrim($last->nodeValue ?? '');
            }
        }
    }

    private function node(\DOMXPath $xpath, string $query, \DOMNode $context): ?\DOMNode
    {
        foreach ($xpath->query($query, $context) ?: [] as $node) {
            return $node instanceof \DOMNode ? $node : null;
        }

        return null;
    }

    /**
     * XPath predicate matching the elements carrying a given marker value.
     */
    private function marked(string $attribute, string $value): string
    {
        return \sprintf("[@%s='%s']", $attribute, $value);
    }

    private function insidePreserved(\DOMNode $node): bool
    {
        for ($parent = $node->parentNode; null !== $parent; $parent = $parent->parentNode) {
            if ($parent instanceof \DOMElement && ('pre' === $parent->nodeName || 'code' === $parent->nodeName || self::PRE === $parent->getAttribute(self::MARKER))) {
                return true;
            }
        }

        return false;
    }

    private function absolutize(\DOMXPath $xpath, \DOMElement $root, string $pageUrl): void
    {
        $parts = parse_url($pageUrl);
        if (!isset($parts['scheme'], $parts['host'])) {
            return;
        }
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $directory = mb_rtrim(\dirname($parts['path'] ?? '/'), '/');

        foreach ([['a', 'href'], ['img', 'src']] as [$tag, $attribute]) {
            foreach ($this->elements($xpath, \sprintf('.//%s[@%s]', $tag, $attribute), $root) as $node) {
                $value = mb_trim($node->getAttribute($attribute));

                if ('' === $value || '#' === $value[0] || 1 === preg_match('#^([a-z][a-z0-9+.-]*:)#i', $value)) {
                    continue;
                }

                $node->setAttribute($attribute, match (true) {
                    str_starts_with($value, '//') => $parts['scheme'] . ':' . $value,
                    str_starts_with($value, '/') => $origin . $value,
                    default => $origin . $directory . '/' . $value,
                });
            }
        }
    }

    /**
     * @return list<\DOMElement>
     */
    private function queryWithin(\DOMXPath $xpath, \DOMElement $root, string $selector): array
    {
        return $this->elements($xpath, $this->css->toXPath($selector, './/'), $root);
    }

    /**
     * @return list<\DOMElement>
     */
    private function elements(\DOMXPath $xpath, string $query, ?\DOMNode $context = null): array
    {
        $found = [];
        foreach ($xpath->query($query, $context) ?: [] as $node) {
            if ($node instanceof \DOMElement) {
                $found[] = $node;
            }
        }

        return $found;
    }

    private function firstText(\DOMXPath $xpath, string $query): string
    {
        foreach ($xpath->query($query) ?: [] as $node) {
            return $node->nodeValue ?? '';
        }

        return '';
    }

    private function xpathLiteral(string $value): string
    {
        return "'" . str_replace("'", '', $value) . "'";
    }
}
