<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\EventListener;

use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownContext;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MarkdownUrlGenerator;
use Ecourty\MarkdownNegotiationBundle\Negotiation\MediaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Maps `<url>.md` (and `<dir>/index.md` for `<dir>/`, `/index.md` for `/`) onto `<url>` with `Accept: text/markdown`, before routing.
 *
 * The request is re-initialised in place (public API, resets the cached path info), so the router, the controller
 * and the negotiation see an ordinary Markdown request. The `_markdown_suffix` attribute lets the later listeners
 * answer 404 when the matched route is not opted in, and keep redirects on the `.md` URL.
 */
final class SuffixListener
{
    public function __construct(private readonly bool $enabled)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$this->enabled || !$event->isMainRequest() || !\in_array($request->getMethod(), [Request::METHOD_GET, Request::METHOD_HEAD], true)) {
            return;
        }

        $path = $request->getPathInfo();
        if (!str_ends_with($path, MarkdownUrlGenerator::SUFFIX)) {
            return;
        }

        $stripped = mb_substr($path, 0, -mb_strlen(MarkdownUrlGenerator::SUFFIX));
        if (str_ends_with($stripped, '/')) {
            return; // "/.md" or "/dir/.md": a dotfile name, not a suffix
        }
        if (str_ends_with($stripped, '/' . MarkdownUrlGenerator::INDEX)) {
            $stripped = mb_substr($stripped, 0, -mb_strlen(MarkdownUrlGenerator::INDEX)); // "/index.md" -> "/", "/docs/index.md" -> "/docs/"
        }

        $rawQuery = $request->server->get('QUERY_STRING');
        $query = \is_string($rawQuery) ? $rawQuery : '';
        $server = $request->server->all();
        $server['REQUEST_URI'] = $request->getBaseUrl() . $stripped . ('' !== $query ? '?' . $query : '');
        $server['HTTP_ACCEPT'] = MediaType::MARKDOWN;

        $request->initialize(
            $request->query->all(),
            $request->request->all(),
            [...$request->attributes->all(), MarkdownContext::SUFFIX_ATTRIBUTE => true],
            $request->cookies->all(),
            $request->files->all(),
            $server,
            $request->getContent(),
        );
    }
}
