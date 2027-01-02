# 0031: Games and apps sign in as public OIDC clients

**Status:** Accepted. **Type:** Decision. Builds on [0023](0023-portal-as-oidc-issuer.md).

**Context.** The Unity client of Vang Vieng Online should use the same accounts as the sites.

It must work on desktop, phones and the web.

**Decision.** An app is a client without a secret, because anyone can read a secret from a program or a web page. It uses the browser and PKCE, and differs only in its return address: a loopback address on desktop, a private scheme on phones, and a page on the game's own site for web builds. Web builds may call the portal's token, user and key addresses from any site, without cookies. The person is asked for consent, because another program could pretend to be the app.

**Consequences.** One sign-in flow serves all three versions of a game. The game server must verify tokens itself.
