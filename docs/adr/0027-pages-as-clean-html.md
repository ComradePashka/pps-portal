# 0027: Pages are stored as cleaned HTML

**Status:** Accepted. **Type:** Decision.

**Context.** Owners need pages with text, images and videos, and want to edit HTML directly. Artists can edit pages too, so page text cannot be trusted.

**Decision.** One editor produces HTML, which is cleaned against a list of allowed elements when saved. Gallery images and embeds are stored as references. Collections are pages inside a page, not a separate concept.

**Alternatives.** A block builder gives more layout control but ties the content to its own format. Markdown is simpler but has no visual editing.

**Consequences.** Content is portable and safe to show. Free layouts need custom CSS classes. A new embed service needs a small code change.
