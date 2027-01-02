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

**Instagram is used for publishing, not for sign-in.** These are two separate things: a visitor signs in with Facebook, while a Brand posts to its own Instagram account with a token saved in the admin panel. Meta [shut down the Basic Display API in December 2024](https://developers.facebook.com/blog/post/2024/09/04/update-on-instagram-basic-display-api). The remaining [API with Instagram Login](https://developers.facebook.com/documentation/instagram-platform/instagram-api-with-instagram-login) is for professional accounts. Publishing to Instagram uses separate tokens; see [architecture](architecture.md#social-publishing). Facebook sign-in is the alternative.

## Setting up providers

There are two kinds of keys. The application never mixes them. For Meta, use two apps: one for sign-in and one for publishing.

| | Sign-in | Publishing |
|---|---|---|
| Who uses it | any visitor | one Brand |
| Where it is kept | `.env`, read by `config/services.php` | encrypted in the database, entered under Accounts in the admin panel |
| Networks | Facebook, GitHub, Microsoft, Apple | Facebook Page, Instagram, Telegram |

A new Instagram account therefore needs no change in `config/services.php`. After changing `.env` in production, run `artisan config:cache`.

The return address is always `{APP_URL}/auth/social/{provider}/callback`. It must match exactly, including `https`.

### GitHub

1. Open Settings, Developer settings, OAuth Apps, [New OAuth App](https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/creating-an-oauth-app).
2. Enter `APP_URL` as the homepage and the return address as the callback.
3. Generate a client secret. Put both values in `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET`.

### Facebook sign-in

1. In the [app dashboard](https://developers.facebook.com/apps/), create an app with the use case "Authenticate and request data from users with Facebook Login" and add the `email` permission to it. An app made for managing Pages has Facebook Login for Business instead, which [does not allow a sign-in that asks only for name and email](https://developers.facebook.com/documentation/facebook-login/facebook-login-for-business) and cannot be switched back. Facebook then says "This app needs at least one supported permission".
2. Add the return address under the login settings, as a valid OAuth redirect URI.
3. Copy the App ID and App Secret from the basic settings to `FACEBOOK_CLIENT_ID` and `FACEBOOK_CLIENT_SECRET`.
4. In production, switch the app to Live. Until then only people with a role in the app can sign in.

**In development**, Facebook refuses `http://portal.localhost` with "HTTPS is required for all redirect URLs", but accepts `http://localhost` while the app is in development mode. Leave the redirect list empty and set `FACEBOOK_REDIRECT_URI=http://localhost/auth/social/facebook/callback` in `.env`. The portal then receives the answer there and passes it to its own address; this is switched off in production. Leave the variable out in production, so that the normal return address is used.

### Microsoft

1. New applications [must belong to a directory](https://learn.microsoft.com/en-us/answers/questions/1663127/question-regarding-notification-about-being-requir). If a personal account has none, create an Azure account first; that creates one.
2. In the [Entra admin center](https://entra.microsoft.com), open App registrations, [New registration](https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app).
3. Choose any Entra directory plus personal Microsoft accounts. This matches `MICROSOFT_TENANT=common`, the default.
4. Add the platform Web with the return address.
5. Under Certificates & secrets, create a client secret and copy its value, not its ID. It lasts [at most 24 months](https://learn.microsoft.com/en-us/graph/auth-register-app-v2), so note the date.
6. Put the Application (client) ID and the secret in `MICROSOFT_CLIENT_ID` and `MICROSOFT_CLIENT_SECRET`.

### Apple

Apple needs a paid Developer Program membership and a [real domain: no localhost and no IP address](https://developer.apple.com/documentation/signinwithapple/configuring-your-webpage-for-sign-in-with-apple).

1. Under Identifiers, create an App ID with the capability Sign in with Apple.
2. Create a [Services ID](https://developer.apple.com/help/account/identifiers/register-a-services-id/) linked to it. Enter the portal's domain without `https://`, and the full return address.
3. Under Keys, create a key for Sign in with Apple. The `.p8` file can be downloaded only once.
4. Set `APPLE_CLIENT_ID` to the Services ID, not the App ID. Set `APPLE_TEAM_ID`, `APPLE_KEY_ID`, and `APPLE_PRIVATE_KEY` to the contents of the `.p8` file.

### Facebook Page and Instagram publishing

1. Add the use case for managing a Page to the Meta app. You need full access to the Page and a role in the app.
2. In the [Graph API Explorer](https://developers.facebook.com/tools/explorer/), create a user token with `pages_show_list`, `pages_read_engagement` and `pages_manage_posts`. For Instagram add `instagram_basic` and [`instagram_content_publish`](https://developers.facebook.com/documentation/instagram-platform/content-publishing). If the Page belongs to a business portfolio, also add `business_management`.
3. Extend it in the [Access Token Debugger](https://developers.facebook.com/tools/debug/accesstoken/). Otherwise everything made from it stops after about an hour.
4. With the extended token, run `GET /me/accounts?fields=id,name,link,tasks,business,instagram_business_account`. It [lists every Page you can work on](https://developers.facebook.com/documentation/pages-api/manage-pages.md), not only those in one portfolio, so several results are normal. Choose yours by `link`; its `tasks` must include `CREATE_CONTENT`. An empty `business` means the Page is in no portfolio, or the token lacks `business_management`; publishing does not need a portfolio. Then run `GET /{page-id}?fields=name,access_token` and use that Page's `id` and `access_token`, not your own token.
5. For Instagram, link the professional account to the Page and run `GET /{page-id}?fields=instagram_business_account`. Use the returned `id` with the same Page token.
6. Save them under Accounts in the Brand's admin panel. Publishing needs a public HTTPS address, because Meta downloads the pictures from the site.

### How Meta's model works

- The **Graph API is not GraphQL**. It is an ordinary web API whose addresses follow objects: an object such as a Page is a *node*, its properties are *fields*, and its lists, such as posts, are *edges*. `GET /{page-id}?fields=name` reads a field, and `POST /{page-id}/feed` adds to an edge. See the [overview](https://developers.facebook.com/docs/graph-api/overview/).
- The **app** is your program, the **business portfolio** is the owner of Pages and accounts, the **Page** is where posts appear, and an **Instagram professional account** is reached through its linked Page. Most setup problems are a missing link in this chain.
- A **token** means "this app may do these things for this person or Page". A user token gives a list of Pages, and each Page has its own token, which is the one that posts.
- **Permissions** are approved by the person. To use them for people without a role in your app, Meta also reviews the app.

### Publishing to other providers

| Provider | Blog or feed to post to |
|---|---|
| GitHub | No social feed. Releases suit game downloads, with [files under 2 GiB each](https://docs.github.com/en/repositories/releasing-projects-on-github/about-releases); GitHub Pages can host a static blog. |
| Microsoft | None. LinkedIn belongs to Microsoft but has its own developer platform and would need its own adapter. |
| Apple | None. |

## Games and other apps

A Unity game signs people in with the same portal account. An owner registers it under Organizations, in "Games and apps that sign in here". It gets a client ID but no secret, because anyone can read a secret from a program or a web page. All versions of a game use the same steps and can share one client ID; only the way back differs:

| Version | Return address to register | How the game gets the answer |
|---|---|---|
| Desktop | `http://127.0.0.1/callback`, without the port | listens on a free port and opens the system browser with that port in the address |
| Phone | a private scheme such as `com.example.game:/callback` | opens the system browser; the system starts the game again with the address |
| Web | a page on the game's site, such as `https://vangvieng.example/play/callback` | sends the page itself to the portal, and keeps `state`, `nonce` and `code_verifier` in `sessionStorage` until it comes back |


1. Create random `state`, `nonce` and `code_verifier` values, and open `{issuer}/oauth/authorize` with `response_type=code`, `client_id`, `redirect_uri`, `scope=openid profile email`, `state`, `nonce`, `code_challenge` and `code_challenge_method=S256`. All are required.
2. Check `state` in the answer. Post `grant_type=authorization_code`, `client_id`, `redirect_uri`, `code` and `code_verifier` to `{issuer}/oauth/token`.
3. Verify the ID token with the keys from `{issuer}/.well-known/openid-configuration`, including `nonce`. Its `sub` is the player's permanent ID.
4. The access token lasts 15 minutes and the refresh token one hour. Each refresh gives a new refresh token.

Do not show the sign-in page inside the game; Google and others block that, and players cannot see whose page it is. The game server must check tokens itself and never trust a player ID sent by the game. A web build may call the token, user and key addresses from its own site. In development, `http` is accepted for the Brand's own local address.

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

The founder has used real GitHub and Facebook applications. A game's sign-in is covered by tests, but not yet tried from Unity. Not checked: Microsoft and Apple with real credentials, and email delivery. Apple cannot be tried on local addresses.
