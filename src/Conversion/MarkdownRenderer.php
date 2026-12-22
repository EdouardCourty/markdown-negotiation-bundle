<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Conversion;

use Ecourty\MarkdownNegotiationBundle\Event\PostConvertEvent;
use Ecourty\MarkdownNegotiationBundle\Event\PreConvertEvent;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Turns the HTML of a response into a Markdown document (front-matter + body), with PSR-6 caching.
 */
final class MarkdownRenderer
{
    private const CACHE_KEY_PREFIX = 'md_';

    public function __construct(
        private readonly HtmlExtractor $extractor,
        private readonly MarkdownConverterInterface $converter,
        private readonly FrontMatterBuilder $frontMatter,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly bool $frontMatterEnabled,
        private readonly ?CacheItemPoolInterface $pool,
        private readonly int $defaultTtl,
        private readonly string $fingerprint = '',
    ) {
    }

    public function render(string $html, Request $request, MarkdownContext $context): string
    {
        $pre = new PreConvertEvent($html, $request, $context);
        $this->dispatcher->dispatch($pre);
        $html = $pre->getHtml();

        $item = null;
        if (null !== $this->pool && $context->cache) {
            $key = self::CACHE_KEY_PREFIX . hash('xxh3', $this->fingerprint . "\0" . $html . "\0" . $context->root . "\0" . json_encode($context->meta, \JSON_THROW_ON_ERROR));
            $item = $this->pool->getItem($key);
            if ($item->isHit() && \is_string($item->get())) {
                return $item->get();
            }
        }

        $extracted = $this->extractor->extract($html, $context->root, $request->getUri());

        $body = $this->converter->convert($extracted->html);
        $body = strtr($body, $extracted->raw);
        $body = $this->tidy($body);

        $markdown = $this->frontMatterEnabled
            ? $this->frontMatter->build([...$extracted->meta, ...$context->meta]) . $body
            : $body;

        $post = new PostConvertEvent($markdown, $request, $context);
        $this->dispatcher->dispatch($post);
        $markdown = $post->getMarkdown();

        if (null !== $this->pool && null !== $item) {
            $item->set($markdown)->expiresAfter($context->ttl ?? $this->defaultTtl);
            $this->pool->save($item);
        }

        return $markdown;
    }

    /**
     * Normalises the whitespace left by the converter: blank lines, stray leading/trailing spaces, headings.
     */
    private function tidy(string $markdown): string
    {
        $lines = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $markdown)) as $line) {
            $line = '' === mb_trim($line) ? '' : (str_ends_with($line, '  ') ? mb_rtrim($line) . '  ' : mb_rtrim($line));
            // 1-3 leading spaces are noise; 4+ are code blocks or nested lists, and list markers keep their indentation.
            $line = (string) preg_replace('/^ {1,3}(?! |[-*+] |\d+\. )/', '', $line);
            $line = (string) preg_replace('/^(#{1,6}) +/', '$1 ', $line);
            $lines[] = $line;
        }

        return mb_trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines))) . "\n";
    }

    /**
     * Front-matter for a response whose body was already produced as Markdown by a `.md.twig` template.
     */
    public function prepareMarkdownTemplateOutput(string $markdown, MarkdownContext $context): string
    {
        $body = mb_trim($markdown) . "\n";

        return $this->frontMatterEnabled ? $this->frontMatter->build($context->meta) . $body : $body;
    }
}
