# Administrator guide

The Documentation Center (tool_mdocs) turns the Markdown documentation shipped
inside your installed plugins into a browsable Documentation Center in Moodle,
and holds any pages your site writes itself. This guide covers installation,
settings, permissions, keeping the index fresh and personal data. For reading,
searching and writing documentation, see the [user guide](user-guide.md).

## Installation

The plugin requires Moodle 4.5 (LTS) to 5.3 and PHP 8.1 or later.

1. Copy this plugin to `admin/tool/mdocs` in your Moodle installation.
2. Visit **Site administration ▸ Notifications** to complete installation.
3. Go to **Site administration ▸ Plugins ▸ Admin tools ▸ Documentation Center**.

Installation adds a **Documentation Center** category under **Admin tools**
with two entries:

- **Browse documentation** — the Documentation Center itself, for anyone holding
  `tool/mdocs:view`.
- **Settings** — the inclusion rules below, for anyone holding
  `tool/mdocs:manage`.

## Settings

Under **Site administration ▸ Plugins ▸ Admin tools ▸ Documentation Center ▸
Settings**:

| Setting | Default | Behaviour |
| --- | --- | --- |
| **Included folders** | `docs` | Everything inside a matching folder, at any depth. One folder name per line. |
| **Included file names** | `readme.md`, `index.md` | A file whose own name matches, wherever it is found. One file name per line. |
| **Never include** | *(empty)* | A file whose own name matches, or that sits inside a matching folder. |
| **Include every Markdown file** | Off | Indexes every `.md` file in every plugin, ignoring the two lists above. |
| **Include core subsystems** | Off | Also scans Moodle core subsystems, not just installed plugins. |
| **Maximum file size** | 1 MB | Files larger than this are skipped during indexing. Choices: 256 KB, 512 KB, 1 MB, 2 MB, 5 MB. |

How the lists work together:

- The two inclusion lists **add up**: a file is indexed when it matches either.
  "Everything in `docs`, and also `readme.md` and `changes.md`" is both lists at
  once.
- **Never include** wins over everything above it. It is matched against a
  file's own name (`install.md`) and against every folder in its path
  (`examples`), so it is how you keep one unwanted file out without having to
  narrow the rules for all the others.
- All three lists take one entry per line and are case-insensitive, so
  `README.md` matches a `readme.md` rule.
- **Include every Markdown file** ignores the two inclusion lists; **Never
  include** still applies.
- Pages written in Moodle are always included, whatever the lists say.
- These directories are never scanned, because they hold other people's
  documentation rather than the plugin's own: `.git`, `node_modules`, `vendor`,
  `build`, `fixtures`, `yui` and `phpunit`.

Changing any of these settings marks the index stale, and it rebuilds itself on
your next visit to the Documentation Center — you do **not** need to press
*Rebuild index* afterwards. See
[Keeping the index fresh](#keeping-the-index-fresh) below.

## Permissions

Four capabilities control access. The first three are system-level; the fourth
is checked against the context of the page being viewed.

| Capability | Allows | Default roles |
| --- | --- | --- |
| `tool/mdocs:view` | View the Documentation Center | Manager |
| `tool/mdocs:manage` | Configure the Documentation Center and rebuild the index | Manager |
| `tool/mdocs:managepages` | Create, edit and delete documentation pages | Manager |
| `tool/mdocs:viewcontextual` | See the documentation that belongs to the page being viewed | Manager, Course creator, Editing teacher, Teacher |

`tool/mdocs:manage` carries the RISK_CONFIG risk bitmask, and
`tool/mdocs:managepages` the RISK_XSS one, because they change configuration
and accept authored content respectively.

`tool/mdocs:viewcontextual` is deliberately not `tool/mdocs:view`: that one is
a system capability, and a teacher's role is assigned in a course, so a teacher
never holds it. `tool/mdocs:viewcontextual` is checked against the context of
the page being viewed, which walks up the tree: a manager assigned at the system
holds it everywhere, and a teacher holds it inside their own course and nowhere
else. It is the same approach core takes for its own documentation links
(`moodle/site:doclinks`). Teachers can therefore read the contextual help
without being able to open the Documentation Center itself.

## Keeping the index fresh

The catalogue of plugin documentation rebuilds itself when it needs to:

- **On a settings change** — changing the inclusion rules marks the index
  stale, and it rebuilds on your next visit.
- **When plugins are installed, upgraded or removed** — the set of installed
  plugin versions is part of the staleness check.
- **Nightly** — the scheduled task *Rebuild the documentation index*
  (Site administration ▸ Server ▸ Scheduled tasks) runs every day shortly after
  04:00, and is non-blocking.

The **Rebuild index** button on the Documentation Center page forces one on
demand. You need it in the one case the checks above cannot detect: when a
Markdown file inside a plugin has been **edited in place** without the plugin's
version changing. A rebuild also drops the cached rendered output, so edited
documents are shown fresh.

Pages you write are never affected by any of this: they are saved directly and
appear immediately.

## Personal data

Documentation read from inside plugins holds no personal data: it is files on
disk, and nothing is recorded about who reads them.

Pages authored in Moodle do hold personal data, because each one records who
wrote it and who last edited it, and any image uploaded to a page records who
uploaded it. Moodle's privacy tools cover this through the plugin's privacy
provider:

- A **data export** for a user includes every page they wrote or edited, with
  its text, its timestamps and its images.
- A **data deletion** request removes the person from the page, but **keeps the
  page**. The pages are your site's documentation rather than anybody's personal
  content, so the link to a person is removed — that is the part that is
  personal — while the documentation itself stays.
