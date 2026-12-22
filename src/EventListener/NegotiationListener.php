<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\EventListener;

use Ecourty\MarkdownNegotiationBundle\Attribute\Markdown;
use Ecourty\MarkdownNegotiationBundle\Negotiation\AcceptNegotiator;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Decides, once the controller is known and BEFORE it renders anything, whether the route is eligible
 * and whether Markdown was negotiated. The decision is stored as the `_markdown` request attribute.
 */
final class NegotiationListener
{
    /**
     * @param list<string> $paths regular expressions opting routes in without the attribute
     */
    public function __construct(
        private readonly AcceptNegotiator $negotiator,
        private readonly array $paths,
        private readonly string $defaultRoot,
        private readonly bool $defaultCache,
    ) {
    }

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest() || !$request->isMethodSafe() || !\in_array($request->getMethod(), [Request::METHOD_GET, Request::METHOD_HEAD], true)) {
            return;
        }

        $attribute = $this->lastMarkdownAttribute($event->getAttributes(Markdown::class));
        $viaSuffix = true === $request->attributes->get(MarkdownContext::SUFFIX_ATTRIBUTE);

        $eligible = null !== $attribute ? $attribute->enabled : $this->pathMatches($request->getPathInfo());
        if (!$eligible) {
            if ($viaSuffix) {
                throw new NotFoundHttpException('This page has no Markdown representation.');
            }

            return;
        }

        $request->attributes->set(MarkdownContext::ATTRIBUTE, new MarkdownContext(
            active: $viaSuffix || $this->negotiator->prefersMarkdown($request),
            root: $attribute->root ?? $this->defaultRoot,
            cache: $attribute->cache ?? $this->defaultCache,
            ttl: $attribute?->ttl,
        ));
    }

    /**
     * Class-level attributes come first, method-level ones last: the last one wins.
     *
     * @param array<mixed> $attributes
     */
    private function lastMarkdownAttribute(array $attributes): ?Markdown
    {
        $last = null;
        foreach ($attributes as $attribute) {
            if ($attribute instanceof Markdown) {
                $last = $attribute;
            }
        }

        return $last;
    }

    private function pathMatches(string $path): bool
    {
        foreach ($this->paths as $pattern) {
            if (1 === preg_match('#' . str_replace('#', '\#', $pattern) . '#', $path)) {
                return true;
            }
        }

        return false;
    }
}
