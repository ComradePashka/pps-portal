# 0022: Organization is a creator's workspace

**Status:** Accepted. **Type:** Decision.

**Context.** One person owns every Brand today, but shared control must be possible later.

**Decision.** An Organization owns Brands. People belong to it through a membership with a role, `owner` or `member`, and it can have several owners. It holds no tax, shareholder, licensing or compliance data.

**Consequences.** Adding a co-owner is a new membership, not a schema change. All owners have equal control, and the application does not settle disputes between them. There is no screen for managing owners yet.
