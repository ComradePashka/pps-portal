# Architecture decisions

**Original status** is the status in the founder's first list; "none" means it had none. **Recommended status** is a proposal and changes nothing until the founder confirms it. **Note in ARD.md** is the comment from the later version of that file.

Statuses for decisions are Proposed, Accepted, Rejected, Superseded and Deprecated. "Required" and "Confirmed" are kept as originally written, but they describe requirements rather than the state of a decision.

## Original decisions

| ADR | Decision | Type | Original status | Note in ARD.md | Recommended status | Now |
|---|---|---|---|---|---|---|
| 0001 | Modular monolith initially | Decision | Proposed | Accept | Accepted | In use |
| 0002 | Docker and Laravel Sail for development | Decision | none | Accept | Accepted | In use |
| 0003 | Laravel | Decision | Proposed | Accept | Accepted | In use |
| 0004 | React | Decision | none | Accept | Accepted | In use |
| 0005 | Inertia instead of a separate SPA and API | Decision | none | Accept | Accepted; see [0026](0026-inertia-and-server-rendering.md) | In use |
| 0006 | PostgreSQL | Decision | Proposed | Accept | Accepted | In use |
| 0007 | Object storage for media | Decision | none | Accept as target; defer implementation | Accepted | Deferred; disks are configurable |
| 0008 | Centralized identity | Decision | Proposed | Accept | Accepted; see [0023](0023-portal-as-oidc-issuer.md) | In use |
| 0009 | Brand-scoped permissions | Requirement | Required | Accept, but keep permissions lightweight | Accepted | In use, two roles |
| 0010 | Independent Brand domains | Decision | Proposed | Accept | Accepted | In use |
| 0011 | Website as source of truth | Principle | Required | Accept | Accepted | In use |
| 0012 | Social networks as distribution channels | Principle | Required | Accept | Accepted; see [0029](0029-social-publishing.md) | In use |
| 0013 | Adapter pattern for integrations | Principle | none | Accept as a design principle | Accepted | In use for payments and social networks |
| 0014 | Queue-based publishing | Implementation strategy | none | Accept as a future implementation | Accepted; see [0029](0029-social-publishing.md) | In use |
| 0015 | Media ownership and portability | Requirement | Required | Accept, with simple provenance and permissions | Accepted; see [0024](0024-reusable-media.md) | In use; no export yet |
| 0016 | First-party lead storage | Requirement | none | Accept | Accepted | In use |
| 0017 | Collaborators from the beginning | Requirement | Confirmed | Accept | Accepted; see [0025](0025-contributor-publishing-and-departure.md) | In use |
| 0018 | Jungle Fairies first | Implementation strategy | Confirmed | Accept | Accepted | In progress |
| 0019 | Custom commerce rather than marketplace dependency | Decision | Required | Accept as a future direction | Accepted; see [0028](0028-own-shop.md) | In use |
| 0020 | VPS for initial hosting | Decision | Proposed | Accept as target, defer purchase | Accepted | Deferred |
| 0021 | AI-assisted implementation | Principle | Confirmed | Accept | Accepted | In use |

## New decisions

These follow the founder's instructions of December 2026 and January 2027 and are implemented. Proposed ones contain choices the founder has not reviewed yet.

| ADR | Decision | Status |
|---|---|---|
| [0022](0022-organization-as-workspace.md) | Organization is a creator's workspace | Accepted |
| [0023](0023-portal-as-oidc-issuer.md) | The portal is the OIDC issuer from the first release | Accepted; library choice awaits founder review |
| [0024](0024-reusable-media.md) | Media is separate from the Brands that use it | Accepted |
| [0025](0025-contributor-publishing-and-departure.md) | Contributors publish directly and keep control when they leave | Accepted |
| [0026](0026-inertia-and-server-rendering.md) | Inertia everywhere, server rendering for Brand pages | Accepted |
| [0027](0027-pages-as-clean-html.md) | Pages are stored as cleaned HTML | Proposed |
| [0028](0028-own-shop.md) | A small shop of our own with replaceable payment providers | Proposed |
| [0029](0029-social-publishing.md) | Social posts are never repeated automatically | Proposed |
| [0030](0030-crowdfunding.md) | Simple crowdfunding with payments confirmed by hand | Proposed |
| [0031](0031-installed-apps.md) | Installed apps sign in as public OIDC clients | Proposed |
| [0032](0032-single-server-deployment.md) | One server with Docker Compose and FrankenPHP | Proposed |

Write a separate record only when a decision has real alternatives or consequences worth remembering. For the rest, a row here is enough.
