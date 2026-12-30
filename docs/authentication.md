# Authentication

The portal is the only place where people enter credentials. It is an OpenID Connect issuer, and every Brand domain is a separate client of it. No external identity provider is involved in the design.

## Sign-in on a Brand site

1. The Brand site redirects to the portal with a PKCE challenge, `state` and `nonce`.
2. The user signs in on the portal, or already has a portal session.
3. The portal redirects to the exact registered address, `/auth/callback` on that domain, with a one-time code.
4. The Brand site exchanges the code from its server and checks the ID token's signature, issuer, audience, expiry and nonce.
5. It starts its own local session. Access and refresh tokens are discarded, because nothing needs them yet.

The issuer refuses requests without the code flow, S256 PKCE, `state` and `nonce`, even from confidential clients. Client secrets are encrypted in the database. Issuer routes return 404 on Brand domains.

## Sign-out

- **Sign out** on a Brand site ends only that site's session.
- **Sign out everywhere** ends the portal session and every Brand session on every device.

Each session stores the user's `session_epoch`, and signing out everywhere increases it. This works because all sites share one application and database. A Brand moved to a separate application would need standard OIDC logout notifications instead.

## Accounts and external providers

Email with password works now. Facebook, Apple, Microsoft and GitHub are implemented, and each appears only when its credentials are in `.env`.

- An external account is matched only by the provider's own user ID, never by email. Otherwise, controlling an email address at a provider could give access to someone else's account.
- Linking a provider to an existing account requires a signed-in user who recently confirmed their password.
- GitHub and Apple can prove that an email is verified. Accounts from Facebook and Microsoft must verify it with us.
- Resetting the password of an unverified account removes its linked providers. This stops someone from preparing an account in another person's name.

**Instagram is not offered as a sign-in method.** Meta [shut down the Basic Display API in December 2024](https://developers.facebook.com/blog/post/2024/09/04/update-on-instagram-basic-display-api). The remaining [API with Instagram Login](https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-instagram-login) is for professional accounts. Publishing to Instagram uses separate tokens; see [architecture](architecture.md#social-publishing). Facebook sign-in is the alternative.

## Library choice

We do not write protocol code ourselves. Figures are from December 2026.

| Role | Chosen | Considered |
|---|---|---|
| Issuer | `laravel/passport` with `mindtwo/laravel-identity` | `jeremy379/laravel-openid-connect`: widely used, but no logout support. `admin9-labs`: ships no tests. |
| Client | `facile-it/php-openid-client` | `kovah/laravel-socialite-oidc`: signature check off by default, issuer and audience never checked. `jumbojett`: last release in 2024. |

`mindtwo/laravel-identity` is the main maintenance risk. It dates from June 2026, comes from one vendor, is still 0.x and has about 2,100 downloads a month. We chose it because it is tested and supports session identifiers and logout. Passport still does the OAuth work and Brand sites use only standard OIDC, so replacing it would not change them. Review its changelog and run `tests/Feature/Oidc` before every upgrade.

## Limits and risks

| Issue | What we do |
|---|---|
| The client library accepts an ID token without a nonce | `BrandOidcClient` requires the exact nonce |
| It requires `at_hash` when an access token is present, and the issuer does not send it | access tokens are dropped before verification; `at_hash` is optional in the code flow |
| The issuer's `iat` has microseconds, so new tokens can look issued in the future | 10 seconds of clock tolerance |
| The issuer package reads signing keys only from files | `config/identity.php` also passes on `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` |
| One of its services keeps the first request in memory | do not use Octane until this is fixed or worked around |
| Losing or leaking the signing key affects every site | never commit `storage/oauth-*.key`; back it up securely in production |
| Changing the portal's address changes the issuer | treat it as a migration |

## What has been checked

Automated tests cover sign-in, tampered and replayed responses, separation between sites, logout, and account linking. Sign-in and sign-out were also run over real HTTP on two local Brand domains.

The founder has signed in with a real GitHub application. Not checked: the other three providers with real credentials, email delivery, and anything over HTTPS. Facebook and Apple require HTTPS, so they cannot be tried on the local addresses.
