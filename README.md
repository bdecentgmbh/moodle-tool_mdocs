# Documentation Center (tool_mdocs)

A Moodle admin tool that turns the Markdown documentation shipped **inside** your
installed plugins into a browsable, in-Moodle Documentation Center — conceptually
like [mkdocs](https://www.mkdocs.org/), but rendered natively by Moodle with no
separate build step. It discovers the `readme.md` and `docs/` files your plugins
already ship and presents them with a sidebar, full-text search and contextual
help, so readers never have to dig through the filesystem. Pages written in
Moodle sit alongside them, searched and read the same way.

## Features

- **Automatic discovery** of `.md` files across every installed plugin (and,
  optionally, Moodle core subsystems), with configurable inclusion rules.
- **mkdocs-like reader** — a component-grouped sidebar tree, rendered Markdown,
  a scroll-spy table of contents and a filter box.
- **Full-text search** across document titles, components, paths *and content*,
  with a snippet showing the match in context.
- **Contextual help** — a book icon in the navbar offers the documentation that
  belongs to the page you are on, with no configuration needed. See
  [conventions](docs/conventions.md).
- **A window that gets out of the way** — drag, resize, pop out into a browser
  window of its own; your browser remembers the position and the size, so the
  next document arrives where you left the last one.
- **User-authored pages** — written in Moodle, standalone or attached to a
  plugin, with a draft/publish flag and embedded images.
- **Secure asset serving** — images referenced from a document are served
  through a hardened endpoint (path-traversal defence, extension allowlist,
  capability check).
- **Cached and indexed** — a database catalogue plus a rendered-output cache; a
  scheduled task and a "Rebuild index" button keep it fresh.

## Requirements

- Moodle 4.5 (LTS) to 5.3.
- PHP 8.1 or later.
- Continuously tested against 4.5, 5.1, 5.2 and 5.3.

## Installation

1. Copy this plugin to `admin/tool/mdocs` in your Moodle installation.
2. Visit **Site administration ▸ Notifications** to complete installation.
3. Go to **Site administration ▸ Plugins ▸ Admin tools ▸ Documentation Center**.

## Documentation

- [User guide](docs/user-guide.md) — reading, searching and writing documentation.
- [Administrator guide](docs/admin-guide.md) — installation, settings, permissions, keeping the index fresh and personal data.
- [Conventions](docs/conventions.md) — how plugin authors name and mark up documents so contextual help finds them.

## Privacy

Documentation read from inside plugins holds no personal data. Pages authored in
Moodle record their author, which Moodle's privacy tools export on request and
unlink on erasure while keeping the page; see the
[administrator guide](docs/admin-guide.md).

## Licence

2026 bdecent GmbH <https://bdecent.de>

GNU GPL v3 or later.
