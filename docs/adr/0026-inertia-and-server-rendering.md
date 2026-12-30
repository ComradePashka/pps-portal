# 0026: Inertia everywhere, server rendering for Brand pages

**Status:** Accepted. **Type:** Decision. Builds on 0004 and 0005.

**Context.** Brand pages must work well in search results and link previews. A mix of Blade and React would mean two frontends.

**Decision.** All pages are React components served through Inertia. Brand pages are rendered on the server, and portal pages only in the browser. One Blade file remains as the HTML shell that Inertia needs.

**Consequences.** Production needs one Node process beside PHP. If it stops, pages still load in the browser, but crawlers that do not run JavaScript see less content. An API can be added when a client needs one.
