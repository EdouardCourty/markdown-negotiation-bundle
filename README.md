# Markdown Negotiation Bundle

[![CI](https://github.com/EdouardCourty/markdown-negotiation-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/EdouardCourty/markdown-negotiation-bundle/actions/workflows/ci.yml)

A Symfony bundle serving a **Markdown representation of your Twig-rendered pages** to AI agents and LLM crawlers, through `Accept: text/markdown` or a `.md` URL. Browsers keep getting HTML.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Core Features](#core-features)
- [Quick Start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
  - [Opting Routes In](#opting-routes-in)
  - [Negotiation](#negotiation)
  - [Content Strategy](#content-strategy)
  - [Twig Helpers](#twig-helpers)
  - [Markdown Templates](#markdown-templates)
  - [Front-matter](#front-matter)
  - [Caching](#caching)
- [Events](#events)
- [Custom Converter](#custom-converter)
- [Development](#development)
- [License](#license)

---

## Requirements

- PHP **≥ 8.4**, with `ext-dom`
- Symfony **≥ 8.1**, with TwigBundle

---

## Installation

```bash
composer require ecourty/markdown-negotiation-bundle
```

Register the bundle in `config/bundles.php` (if not using Symfony Flex):

```php
return [
    // ...
    Ecourty\MarkdownNegotiationBundle\MarkdownNegotiationBundle::class => ['all' => true],
];
```

---

## Core Features

- **Two ways to ask** — `Accept: text/markdown` on the normal URL, or the `<url>.md` URL
- **Opt-in only** — a route is converted when it carries `#[Markdown]` or matches `paths`; nothing else is touched
- **Content strategy** — choose what is kept, dropped and reordered with HTML markers and Twig helpers
- **Markdown templates** — hand-write `x.md.twig` next to `x.html.twig` for full control
- **Front-matter** — title, description, canonical URL, language and `og:*` read from the `<head>`
- **Cache** — any PSR-6 pool, keyed on the rendered content
- **Extensible** — pre/post conversion events and a pluggable converter

---

## Quick Start

Add the attribute to a controller:

```php
use Ecourty\MarkdownNegotiationBundle\Attribute\Markdown;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    #[Route('/articles/{slug}')]
    #[Markdown]
    public function show(string $slug): Response
    {
        return $this->render('article/show.html.twig', ['slug' => $slug]);
    }
}
```

Then request the page either way:

```bash
curl -H 'Accept: text/markdown' https://example.com/articles/hello-world
curl https://example.com/articles/hello-world.md
```

```markdown
---
title: 'Hello world'
url: 'https://example.com/articles/hello-world'
lang: en
description: 'A first article'
---

# Hello world

The content of your `<main>` element, converted to Markdown.
```

---

## Configuration

```yaml
# config/packages/markdown_negotiation.yaml
markdown_negotiation:
    paths: []
    mappings: {}
    root: main
    ignore_selectors: []
    keep_selectors: []
    absolute_urls: true
    suffix: true
    link_header: true
    front_matter:
        enabled: true
        meta: [description, 'og:image', 'og:type']
    cache:
        enabled: true
        pool: cache.app
        ttl: 3600
```

| Option                 | Type       | Default                              | Description                                                                   |
|------------------------|------------|--------------------------------------|-------------------------------------------------------------------------------|
| `paths`                | `string[]` | `[]`                                 | Regular expressions on the path, opting routes in without the attribute       |
| `mappings`             | `map`      | `{}`                                 | HTML template to Markdown template, takes precedence over the naming convention |
| `root`                 | `string`   | `main`                               | CSS selector of the content root (falls back to `<body>`)                     |
| `remove_tags`          | `string[]` | see [Content Strategy](#content-strategy) | Tags removed from the content root; replaces the default list            |
| `ignore_selectors`     | `string[]` | `[]`                                 | CSS selectors removed from the output                                         |
| `keep_selectors`       | `string[]` | `[]`                                 | CSS selectors kept despite `remove_tags` / `ignore_selectors`                 |
| `absolute_urls`        | `bool`     | `true`                               | Rewrite relative link and image URLs as absolute URLs                         |
| `suffix`               | `bool`     | `true`                               | Also serve `<url>.md`                                                         |
| `link_header`          | `bool`     | `true`                               | Advertise the Markdown alternate with a `Link` header                         |
| `front_matter.enabled` | `bool`     | `true`                               | Prepend the front-matter                                                      |
| `front_matter.meta`    | `string[]` | `description`, `og:image`, `og:type` | `<meta>` names copied into the front-matter                                   |
| `cache.enabled`        | `bool`     | `true`                               | Cache converted documents                                                     |
| `cache.pool`           | `string`   | `cache.app`                          | Service id of a PSR-6 pool                                                    |
| `cache.ttl`            | `int`      | `3600`                               | Cache lifetime in seconds                                                     |

---

## Usage

### Opting Routes In

On a class, `#[Markdown]` covers every action. A method attribute overrides the class one:

```php
#[Markdown]
final class ArticleController extends AbstractController
{
    #[Route('/articles/{slug}')]
    public function show(string $slug): Response { /* ... */ }

    #[Route('/articles')]
    #[Markdown(enabled: false)]
    public function list(): Response { /* ... */ }
}
```

The attribute also overrides the configuration for one route:

```php
#[Markdown(cache: false, ttl: 600, root: '#content')]
```

Routes can be opted in without touching controllers:

```yaml
markdown_negotiation:
    paths: ['^/docs/']
```

### Negotiation

- **`Accept` header** — Markdown is served when `text/markdown` is acceptable **and ranks before `text/html`** (quality, then order). `*/*` alone, browsers and requests without the header get HTML.
- **`.md` URL** — `/articles/hello-world.md` serves `/articles/hello-world`; `<dir>/index.md` serves `<dir>/` (`/index.md` for `/`). Useful for tools that cannot set headers.

Only `200` HTML responses to `GET` / `HEAD` main requests are converted.

| Case                                        | Behaviour                                |
|---------------------------------------------|------------------------------------------|
| Opted-in route                              | Response carries `Vary: Accept`          |
| Opted-in route, HTML response               | `Link: <url>.md; rel="alternate"; type="text/markdown"` |
| Markdown response                           | `x-markdown-tokens` (estimated size)     |
| `.md` URL                                   | Single representation, no `Vary`         |
| `.md` URL on a route that is not opted in   | `404`                                    |
| Same-host redirect from a `.md` URL         | Stays on a `.md` URL                     |

### Content Strategy

Only the **content root** (`main` by default) is converted: everything outside it, such as the header and footer, is dropped. Inside it, these tags are removed: `script`, `style`, `noscript`, `template`, `svg`, `iframe`, `canvas`, `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `aside`. So are `[hidden]` and `[aria-hidden="true"]` elements.

Markers in your templates refine this:

| Marker                    | Effect                                                                          |
|---------------------------|---------------------------------------------------------------------------------|
| `data-md="ignore"`        | Element removed (always wins)                                                   |
| `data-md="keep"`          | Element kept even if its tag or a selector would remove it (a breadcrumb `<nav>`) |
| `data-md="pre"`           | `white-space: pre-wrap` content (a postal address): newlines become line breaks |
| `data-md-priority="high"` | Moved right after the top-level block holding the first `<h1>`                  |
| `data-md-priority="low"`  | Moved to the end of the document                                                |
| `data-md-root`            | Used as the content root (first one wins)                                       |

Markdown links cannot wrap blocks, so a clickable card (`<a>` around a heading and a paragraph) moves its link onto the first heading, or is flattened to its text when there is none.

### Twig Helpers

```twig
{# Output in one representation only #}
{% markdown_only %}This is the documentation of Acme. Sections: …{% endmarkdown_only %}
{% html_only %}<aside>Subscribe to our newsletter</aside>{% endhtml_only %}

{# Branch on the representation #}
{% if is_markdown() %}
    <p><a href="{{ url }}">{{ title }}</a> — {{ excerpt }}</p>
{% else %}
    {% include 'article/_card.html.twig' %}
{% endif %}

{# Add front-matter keys #}
{% do md_meta({'tags': article.tags}) %}

{{ user_input|md_escape }}        {# escape Markdown syntax #}
{{ rich_html|html_to_markdown }}  {# convert an HTML fragment #}
```

`markdown_only` content is emitted verbatim, without conversion or escaping.

`markdown_alternate_url()` returns the Markdown URL of the current page, or `null` when the route is not opted in:

```twig
{% set markdown_url = markdown_alternate_url() %}
{% if markdown_url %}
    <link rel="alternate" type="text/markdown" href="{{ markdown_url }}">
{% endif %}
```

### Markdown Templates

When Markdown is negotiated, `render('article/show.html.twig')` uses `article/show.md.twig` if it exists, with the same context and no controller change. `{% extends %}` and `{% include %}` follow the same rule, as does the explicit table:

```yaml
markdown_negotiation:
    mappings:
        'tag/show.html.twig': 'markdown/listing.md.twig'
```

The **first template of the request decides**:

- it has a Markdown variant: the page is rendered from Markdown templates (an include without a variant outputs its HTML, use `|html_to_markdown`);
- it has none: the HTML output is converted as described in [Content Strategy](#content-strategy).

`.md.twig` templates are never auto-escaped: use `md_escape` on user-provided text. An `autoescape_service` defined by your application takes precedence over the one of the bundle, and must then handle `.md.twig` itself.

### Front-matter

Converted pages get `title`, `url` (canonical link, or the request URL), `lang` and the `front_matter.meta` entries from the `<head>`, then the `md_meta()` keys. `.md.twig` pages have no `<head>`: their front-matter comes from `md_meta()` only.

### Caching

The cache key is a hash of the rendered HTML, the content root, the `md_meta()` data and the bundle configuration, so a change of content or configuration is picked up without invalidation. The controller and the template still run on each request: only the conversion is cached.

To disable it in development:

```yaml
when@dev:
    markdown_negotiation:
        cache: false
```

---

## Events

| Event              | Dispatched                                  | Use it to          |
|--------------------|---------------------------------------------|--------------------|
| `PreConvertEvent`  | Before the HTML is analysed                 | Rewrite the HTML   |
| `PostConvertEvent` | With the final Markdown, before caching     | Rewrite the output |

```php
use Ecourty\MarkdownNegotiationBundle\Event\PostConvertEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class AppendLicenseListener
{
    public function __invoke(PostConvertEvent $event): void
    {
        $event->setMarkdown($event->getMarkdown() . "\nContent under CC BY 4.0.\n");
    }
}
```

> Neither event is dispatched for pages rendered from `.md.twig` templates. `PostConvertEvent` is not dispatched on a cache hit: the cached document already includes its changes.

---

## Custom Converter

HTML is converted with [`league/html-to-markdown`](https://github.com/thephpleague/html-to-markdown). To use another converter, implement `MarkdownConverterInterface` and alias it:

```yaml
# config/services.yaml
services:
    Ecourty\MarkdownNegotiationBundle\Conversion\MarkdownConverterInterface: '@App\Markdown\MyConverter'
```

---

## Development

For AI-assisted development and architecture guidelines, see [AGENTS.md](AGENTS.md).

```bash
composer install

composer test               # All tests
composer test-unit          # Unit tests only
composer test-integration   # Integration tests only
composer test-functional    # Functional tests only

composer phpstan            # Static analysis
composer cs-check           # Check code style
composer cs-fix             # Fix code style
composer qa                 # phpstan + cs-check + test
```

---

## License

This bundle is released under the [MIT License](LICENSE).
