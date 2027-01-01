# 0031: Installed apps sign in as public OIDC clients

**Status:** Proposed. **Type:** Decision. Builds on [0023](0023-portal-as-oidc-issuer.md).

**Context.** The Unity client of Vang Vieng Online should use the same accounts as the sites.

**Decision.** An installed app is a client without a secret. It uses the system browser, PKCE, and a loopback address or private scheme. The person is asked for consent, because another program could pretend to be the app.

**Consequences.** Any engine that can open a browser and receive a local request can sign in. The game server must verify tokens itself.
