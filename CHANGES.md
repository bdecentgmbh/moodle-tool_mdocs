# Changelog

## v0.1.0 (2026120200)

First version. Requires Moodle 4.5.

- Automatic discovery of `.md` files across every installed plugin and, optionally, Moodle core subsystems, using the
  `core_component` API, with configurable inclusion rules: index whole folders and named files, with an exclusion list
  that overrides both, or simply index every Markdown file there is.
- mkdocs-like reader: a component-grouped sidebar tree, rendered Markdown, a filter box and an "On this page"
  scroll-spy table of contents; relative links between plugin documents open in the viewer.
- Full-text search across document titles, components, paths and document content, with a snippet showing the match in
  context; results are capped at 30 and code identifiers survive indexing intact.
- Contextual help: a book icon in the navbar offers the documentation that belongs to the page you are on, with what
  is written for you first, and works with no configuration. The document opens in a panel you can drag, resize and
  remember, or pop out into a browser window of its own.
- Optional front matter (`audience`, `pagetypes`, `exclude`, `order`, `edition`, `product`, `requires`) lets plugin
  authors be more precise than the file-name and directory guesses; the block is removed before the document is
  indexed, searched or rendered.
- User-authored pages: managers can write their own Markdown documentation pages directly in Moodle, standalone under
  a "Site documentation" section or attached to a specific plugin, with a draft/publish flag and an editor with a
  formatting toolbar and preview.
- Images referenced from a document or uploaded to a page are served through a hardened endpoint with path-traversal
  defence, an extension allowlist and a capability check.
- Privacy: documentation read from inside plugins holds no personal data; pages authored in Moodle record who wrote
  and last edited them, and the privacy provider exports a user's pages and images and, on erasure, unlinks the author
  while keeping the page.
- A scheduled task rebuilds the documentation index nightly, and the index also rebuilds on a settings change or when
  plugins are installed, upgraded or removed; a "Rebuild index" button forces one on demand.
