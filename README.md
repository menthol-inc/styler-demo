# Live Preview demo

Built 17 Dec 2026. Replaces the old lorem ipsum contact page. Its files live in the public repo https://github.com/menthol-inc/styler-demo (branch `main`). On 18 Dec the repo's `blueprint.json` still had the placeholder addresses, and nothing was in SVN yet.

Visitors land in the editor on a finished homepage, with its header and footer around it. The first heading is selected and its Text settings are open in the Styler tab. A one-line notice tells them to click a block or press Add a section. Home, About, Blog (three posts with pictures) and Contact also work on the public site.

Header and footer come from the Section Library: Header: Logo and Actions, Footer: Centered Nav.

## Files

- `src/setup.php`: fills the site (posts, pages, menus, header, footer). Pages and sections come from the released plugin's own library, so the demo follows each release.
- `src/styler-demo.php`: runs only in the demo. Shows the header and footer in the editor, opens the Styler tab, shows the notice.
- `blueprint.json`: goes to WordPress.org. Loads the two PHP files from GitHub.
- `blueprint-one-file.json` (not stored here): the same demo with the files inside it, to try a change before it's on GitHub. `build.py` writes both.

## Put it online

1. In menthol-inc/styler-demo, `setup.php` and `styler-demo.php` are in `live-preview/`, and `blueprint.json` is at the top.
2. `blueprint.json` loads them from `https://raw.githubusercontent.com/menthol-inc/styler-demo/main/live-preview/`. If the repo or branch changes, run `python3 build.py <new folder address>`.
3. Try it: `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/menthol-inc/styler-demo/main/blueprint.json`
4. Put `blueprint.json` in SVN at `assets/blueprints/blueprint.json`, over the current one.

After that, a push to GitHub changes the live demo without an SVN commit. GitHub serves these files with a 5-minute cache, so a change can take that long to show up. If the repo is renamed, deleted or made private, the demo breaks. To keep a push from changing the demo, use a tag in the address instead of `main`.

## Know before changing it

- The WordPress version isn't pinned. Better Block Editor's demo in its repo is pinned to 6.8 and failed on 17 Dec, because the current plugin needs 7.2.
- `setup.php` sets user 1 before adding anything. Styler writes public CSS only when the current user can edit the page.
- The menus are named in the header and footer blocks, so the sample menus that 1.2.0 publishes can't replace them.
- The header and footer show in the editor on the homepage only. Other pages open the normal way.
- The last part of `styler-demo.php` works around two Add a section bugs in 1.2.0 (below). Remove it once they're fixed.
- `styler-demo.php` finds the Styler tab, the Text section and the "Got it" and "Add a section" buttons by their English labels.
- The homepage has ID 100, because the blueprint opens that ID.

## Add a section bugs in 1.2.0

1. With a block inside a column selected, the new section goes into that column.
2. With "Show template" on and nothing selected, the library says "Section added." and adds nothing. WordPress locks the top level there.

Fix for both: insert inside the Content block (`core/post-content`) when there is one, after the outermost section around the selection, or at the end. The library's Pages tab already works with "Show template" on.

## Checked in Playground, 17–18 Dec (WordPress 7.2, Styler 1.2.0)

17 Dec: editor landing, header and footer in the editor, on the homepage and on a single post; the homepage and the post at 500px wide; Add a section with the heading selected.

18 Dec, with the filled-in `blueprint.json` and both files loaded from menthol-inc/styler-demo: the full demo builds (notice, pages, header, footer with both menus, heading selected in the Styler tab), and Add a section with nothing selected puts the new section at full width at the end of the page, above the footer.

Not tested: the button on WordPress.org, phones, Safari and Firefox.
