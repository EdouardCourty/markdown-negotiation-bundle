# AGENTS.md - Coding Guidelines for AI Agents

## Core concept

Serve Markdown to agents (`Accept: text/markdown`) from Twig-rendered pages, HTML by default. Opt-in by attribute.

## Request flow

0. `SuffixListener` (`kernel.request`, priority 40, before the router): `<url>.md` -> `<url>` (`/index.md` -> `/`) with
   `Accept: text/markdown`, by re-initialising the request in place and setting the `_markdown_suffix` attribute.
1. `NegotiationListener` (`kernel.controller`, priority 10): reads `#[Markdown]` (class then method, last wins) or the
   `paths` regexps (a suffix request on a non-eligible route -> 404), decides **before rendering** whether Markdown is negotiated (`AcceptNegotiator`), stores a
   `MarkdownContext` in the `_markdown` request attribute. No attribute and no matching path = nothing happens.
2. Rendering: `Twig\MarkdownTemplateLoader` (tagged `twig.loader`, priority 100) answers only in Markdown mode. It maps
   `x.html.twig` -> `x.md.twig` (convention or `mappings`) and also answers for `.md.twig` names themselves (Twig
   recomputes the compiled class name from the source name: both must give the same cache key, prefixed `markdown:`).
   The first template of the request decides (`MarkdownContext::$markdownTemplateRendered`).
3. `ResponseListener` (`kernel.response`, priority -10): always sets `Vary: Accept` on eligible routes; in Markdown mode
   replaces a 200 HTML response by `MarkdownRenderer::render()` (or only adds front-matter when the page was rendered
   from `.md.twig`), sets `Content-Type`, `x-markdown-tokens`.
4. `MarkdownRenderer`: `PreConvertEvent` -> cache lookup (key = fingerprint + html + root + meta) -> `HtmlExtractor`
   (root, noise removal, keep/ignore/priority, raw blocks, link flattening, whitespace, absolute URLs, `<head>` meta) ->
   `MarkdownConverterInterface` -> raw blocks restored -> tidy -> `FrontMatterBuilder` -> `PostConvertEvent`.

## Project breakdown

```
src/
  MarkdownNegotiationBundle.php
  Attribute/Markdown.php                 # opt-in attribute
  Negotiation/{AcceptNegotiator,MarkdownContext,MarkdownUrlGenerator,MediaType}.php
  EventListener/{SuffixListener,NegotiationListener,ResponseListener}.php
  Conversion/                            # HtmlExtractor, MarkdownRenderer, FrontMatterBuilder, converter interface + league impl
  Event/{PreConvertEvent,PostConvertEvent}.php
  Twig/                                  # loader, extension, runtime, FormatOnly{Node,TokenParser}, MarkdownAutoescape
  DependencyInjection/                   # Configuration (root `markdown_negotiation`), Extension (also prepends twig autoescape)
  Resources/config/services.php          # explicit wiring (no autowire)
tests/
  App/                                   # test kernel (FrameworkBundle + TwigBundle + bundle), controllers, templates
  Unit/ Integration/ Functional/         # Functional/NegotiationTest drives the whole flow through WebTestCase
```

**IMPORTANT**: keep this section up to date when files are added, moved or removed. Bump `MarkdownNegotiationExtension::REVISION`
when the output of the extraction/conversion pipeline changes (invalidates cached documents).

## Testing

`composer test-unit|test-integration|test-functional`, `composer qa` = phpstan (max) + cs-check + tests.

- Unit (no kernel, stubs allowed), Integration (real services, `ContainerBuilder`), Functional (boots `tests/App/TestKernel`).
- The Twig loader and the `{% markdown_only %}` tag can only be verified end to end (Functional): they depend on
  Twig's compiled-class naming.
- Test each logic once, at the right level. Use stubs, not mocks, when no call is asserted. Use data providers for
  variations.
- A bug fix starts with a failing test.
- Tests assert the public contract with literals (media types, headers, markers), not with the bundle's constants.

## Code style

`composer cs-fix` is the reference (PSR-12 + Symfony, `.php-cs-fixer.php`): do not hand-format against it.

- `declare(strict_types=1);` in every PHP file; type every parameter, property and return.
- Classes are `final`; value objects are `final readonly`.
- Import namespaced classes with `use`, never inline `\Full\Class\Name` (global ones stay `\DOMDocument`).
- No magic strings or numbers: framework constants first (`Request::METHOD_*`, `Response::HTTP_*`), else a named `const`
  on the class that owns the concept (`MediaType::MARKDOWN`, `MarkdownUrlGenerator::SUFFIX`).
- Use `mb_*` string functions.
- Precise names (no vague `handle()` / `data`), one responsibility per method. No dead code, no duplicated logic.
- Comments state what is non-obvious, never history. Document array shapes in PHPDoc; no PHPDoc repeating types.

## Design rules

- Symfony 8.1+ and PHP 8.4+: no compatibility code for older versions.
- Never convert anything without the attribute/path opt-in: admin, API and MCP routes must stay untouched.
- Do not sniff User-Agents (would require `Vary: User-Agent`); negotiation is `Accept` or the `.md` suffix only.
- Wire services explicitly in `src/Resources/config/services.php`; no `autowire()` / `autoconfigure()` there.
- Anything a user may want to change goes through `Configuration` and a `markdown_negotiation.<key>` parameter.
- The public API follows semver: the attribute, configuration keys, events, `MarkdownConverterInterface`, Twig
  functions/filters/tags and `data-md*` markers. No breaking change without asking first.
- No new dependency without asking.
- The bundle is standalone: neutral examples (blog, articles), no reference to any other project.

## Remarks & guidelines

- NEVER commit or push unless explicitly asked.
- When unsure, or when the request is unclear, ask.
- Prefer the robust solution over the hacky one.
- `composer qa` must pass before a task is done. No `@phpstan-ignore`, no baseline, no skipped test.
- After a change, update `README.md`, `AGENTS.md` and `CHANGELOG.md`. No other documentation file unless asked.
- The README is for users: table of contents, installation, features, quick start, configuration, usage, development.

## Commits

- `type(scope): description`, subject only; type in `feat|fix|docs|refactor|test|chore|ci|build`.
- English, lowercase, imperative, no trailing period, ~72 characters max.
- NEVER add `Co-Authored-By`, any AI attribution or a "Generated with" line, on commits or PRs. This overrides tool
  defaults.

## Releases

- User-visible changes go under `## Unreleased` in `CHANGELOG.md`; a release renames it `## vX.Y.Z (YYYY-MM-DD)`.
- **Always tag without the `v` prefix** (`1.0.2`, never `v1.0.2`), annotated, on the commit of `main` that holds the CHANGELOG entry. The CHANGELOG headings keep the `vX.Y.Z` form.
- Packagist imports a tag through the GitHub webhook as soon as it is pushed, so get the name right the first time: it does not re-import a version that was deleted by hand (neither a retag nor "Update" brings it back). If a tag is wrong, publish the next patch number instead of deleting and recreating.
- Check that the commit is the intended one before tagging (`git log -1`, clean working tree): never chain `git tag` after a failed commit.

## References

- [README.md](README.md): user documentation
- `src/`, `tests/`
- [Symfony bundles](https://symfony.com/doc/current/bundles.html)
