# Markdown Negotiation Bundle Changelog

This file contains information about every addition, update and deletion in the `ecourty/markdown-negotiation-bundle` bundle.
It is recommended to read this file before updating the bundle to a new version.

## v1.0.2 (2026-12-23)

Same code as v1.0.1, republished under a new number: Packagist did not re-import 1.0.1 after its first tag (`v1.0.1`) had been deleted. Use `^1.0.2`.

## v1.0.1 (2026-12-22)

### Fixed

- A `HEAD` request on a Markdown URL (`<url>.md` or `Accept: text/markdown`) no longer returns a 500 (`The HTML document has no root element`). An empty or whitespace-only body is not converted; the response only advertises `Content-Type: text/markdown`.

## v1.0.0 (2026-12-22)

First stable release. Requires PHP 8.4+ and Symfony 8.1+.

### Added

- **Negotiation**: Markdown served on `Accept: text/markdown` or on a `<url>.md` URL (`<dir>/index.md` for `<dir>/`), with `Vary: Accept`, a `Link: rel="alternate"` header and `x-markdown-tokens`. Redirects from a `.md` URL stay on a `.md` URL. The `.md` URL and the `Link` header can be disabled (`suffix`, `link_header`).
- **Opt-in**: `#[Markdown]` attribute (class or method, per-route `cache`, `ttl` and `root`) and the `paths` option.
- **Content strategy**: content root selection, noise removal, `data-md`, `data-md-priority` and `data-md-root` markers, block link flattening, absolute URLs. Configurable `root`, `remove_tags`, `ignore_selectors` and `keep_selectors`.
- **Twig**: `markdown_only` / `html_only` tags, `is_markdown()`, `markdown_alternate_url()`, `md_meta()`, `md_escape` and `html_to_markdown`.
- **Markdown templates**: `x.md.twig` convention and explicit `mappings` table.
- **Front-matter** built from the `<head>` and `md_meta()`.
- **Extension points**: PSR-6 cache, `PreConvertEvent` / `PostConvertEvent`, `MarkdownConverterInterface`.
