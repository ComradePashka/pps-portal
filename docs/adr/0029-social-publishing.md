# 0029: Social posts are never repeated automatically

**Status:** Accepted. **Type:** Decision. Builds on 0012, 0013 and 0014.

**Context.** Each Brand uses different networks, and publishing can fail after the network has already accepted the post.

**Decision.** Accounts are data, added per Brand in the admin panel, with one adapter per network. Publishing runs in the queue, once. After an error the owner sees the reason and decides whether to post again.

**Consequences.** No duplicate posts, but someone must look at failures. Tokens are pasted by hand and must be replaced when they expire.
