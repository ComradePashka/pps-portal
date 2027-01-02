# Architecture overview

pps-portal is one Laravel application that serves:

- the **portal** (`APP_URL`): accounts, sign-in, the admin panel of each Brand, artist profiles and the OIDC issuer;
- the **Brand sites**, such as Jungle Fairies and Super-Ninja, each on its own domain.

CryptoArtHut is a separate project in its own repository. It may be connected or merged later; nothing here depends on it.

## How a request is handled

1. `ResolveSite` reads the hostname. The portal host gives the portal, a host in `brand_domains` gives that Brand, and anything else gets a 404.
2. Brand pages use the resolved Brand. The Brand never comes from the URL path or from user input.
3. A session belongs to the site that created it. `EnsureSessionIsValidForSite` rejects it on any other site.
4. React pages are rendered through Inertia. Brand pages are also rendered on the server for search engines and link previews. Portal pages are not.

Each Brand can have several domains, one of them primary. Brands do not use subdomains of the portal or of each other. The `*.localhost` names are for local development only.

## Domain model

```mermaid
erDiagram
    User ||--o{ SocialAccount : "signs in with"
    User ||--o| ArtistProfile : has
    User ||--o{ OrganizationMember : ""
    Organization ||--o{ OrganizationMember : ""
    Organization ||--o{ Brand : owns
    Brand ||--o{ BrandDomain : ""
    Brand ||--o{ BrandMember : ""
    Brand ||--o{ BrandInvitation : ""
    Brand ||--o{ Service : offers
    User ||--o{ BrandMember : ""
    MediaAsset ||--o{ MediaCredit : credits
    ArtistProfile |o--o{ MediaCredit : "credited as"
    MediaAsset ||--o{ BrandMedia : "used through"
    Brand ||--o{ BrandMedia : shows
    Brand ||--o{ Gallery : ""
    Gallery }o--o{ BrandMedia : groups
    Brand ||--o{ Page : ""
    Page |o--o{ Page : contains
    Brand ||--o{ Form : ""
    Service }o--o| Form : "asks with"
    Brand ||--o{ Contact : ""
    Contact ||--o{ Inquiry : sends
    Contact ||--o{ Order : places
    Brand ||--o{ Product : sells
    Order ||--o{ OrderItem : ""
    Order ||--o{ Payment : ""
    Brand ||--o{ FundingGoal : "collects for"
    FundingGoal ||--o{ Donation : ""
    Donation ||--|| Payment : ""
    Contact ||--o{ Donation : gives
    Brand ||--o{ DistributionChannel : "publishes to"
    DistributionChannel ||--o{ DistributionPost : ""
```

| Model | Meaning |
|---|---|
| User | One central identity. `public_id` is the stable identifier given to Brand sites. |
| Organization | A creator's workspace: the ownership context for Brands. It is not a legal or corporate record. It can have several owners. |
| Brand | A public identity with its own site, content and collaborators. |
| BrandDomain | A hostname and its OIDC client. |
| BrandMember | A contributor, with the agreement version and date they accepted, and `left_at` when they leave. |
| ArtistProfile | An artist's public name and biography, independent of any Brand. |
| MediaAsset | One stored original and who manages it: exactly one user or one Organization. |
| MediaCredit | Who made it, and in what role. The name is copied, so the credit survives a deleted profile. |
| BrandMedia | One use of an asset by one Brand, with its title, alternative text, tags and address. Removing it records who and when, and leaves the asset alone. |
| Gallery | A virtual folder. An image can be in several, or in none. |
| Tag | Belongs to one Brand and is used by images and products. Default tags are copied to new images and can then be changed on each one. |
| Page | Text, images and embeds written in the admin panel. A page with children is a collection, such as Fairies with one page per fairy. |
| Form, Inquiry | Questions defined in the admin panel, and one set of answers. |
| Contact | A person who wrote to or bought from one Brand. The same person at another Brand is a separate contact. |
| Product, Order, Payment | The shop. Orders copy names and prices, so later product changes do not alter them. Amounts are whole US cents. |
| FundingGoal, Donation | Something a Brand collects money for, and one contribution. Its amount and state are those of its payment. |
| DistributionChannel, DistributionPost | A social account with its encrypted token, and one publication to it. |

## Permissions

There are two fixed roles in a Brand and no role editor. Above them, a superadmin manages Organizations. This right is given only by `artisan user:superadmin`, never by a form.

| | Organization owner | Contributor | Artist who left |
|---|---|---|---|
| Invite people, see members | yes | no | no |
| Publish to the Brand, without approval | yes | yes | no |
| Remove any content from the Brand | yes | no | no |
| Remove their own content from the Brand | yes | yes | yes |
| Edit a page assigned to them, and their own profile | yes | yes | profile only |
| Galleries, forms, services, requests, contacts, shop, accounts, style | yes | no | no |
| Reuse an artist's asset in another Brand | no | own work only | only where still a member |

| | Superadmin | Organization owner |
|---|---|---|
| Create and delete Organizations | yes | no |
| Manage owners, Brands, domains and apps | yes, everywhere | in their own Organizations |
| See orders, contacts and content of a Brand | only as one of its owners | yes |

Deleting asks for the name. A Brand with paid orders that are not finished cannot be deleted. An Organization must be empty first. A superadmin can make themselves an owner, so this is a boundary against accidents and not against abuse.

The owner is the default manager of every Brand in the Organization. A separate manager role can be added to `BrandRole` later. Access is checked per Brand, so belonging to one Brand gives no access to another.

## Media

- Originals are private and never modified. Public copies have their metadata removed: WebP at 320, 640 and 1920 pixels for pages, one JPEG for link previews and one JPEG for Instagram, which accepts only JPEG.
- An image keeps its address (`/photos/{name}`) and file name. Galleries never appear in it, so moving images between galleries does not affect search results. Each gallery also has its own page.
- Several Brands can use one original. The copies are deleted only when no Brand uses it.
- An artist's upload is managed by the artist. An owner's upload is managed by the Organization.
- Files are on local disks now. `MEDIA_ORIGINAL_DISK` and `MEDIA_PUBLIC_DISK` choose the disk, so object storage needs configuration and a file copy. It has not been tried yet.

## Pages and style

- Text is cleaned when saved. Scripts, inline styles and unknown elements are removed, and embeds work only for the services listed in `App\Services\Embeds`.
- Images and embeds are stored as references and filled in when a page is shown, so a removed image also disappears from every page.
- Colours, logo, favicon and custom CSS are stored per Brand. Custom CSS is not restricted, which is why only owners can edit it.
- Title, description, preview image and structured data come from the content. Owners can override the title and description.

## Shop

An order goes from waiting for payment to paid, being prepared, sent and completed. It can also be cancelled or refunded. Stock is taken when the order is placed and returned when it is cancelled. Unpaid orders are cancelled after `SHOP_UNPAID_ORDER_HOURS`.

Payment providers implement `PaymentGateway`. There are two: manual payment, which the owner confirms, and PayPal. Manual methods can show an account number or wallet address, a network and a QR code; BCEL, Binance, Solana, Telegram Wallet and Payoneer are starting values of this kind. Orders and donations share the methods and adapters. PayPal payments are collected when the customer returns to the site, or else by `payments:check`, which runs every five minutes.

## Crowdfunding

`/support` lists the open goals of a Brand, and `/supporters` is its hall of fame. A donation counts when PayPal confirms it or the owner sees the money; the owner can correct the amount, because crypto and bank transfers rarely match exactly. A reached goal accepts no more money, and leaves the site when the owner marks it as done. Names and messages are shown only if the supporter agreed, and the owner can hide them. Amounts per person and email addresses are never shown.

## Setup and import

A new installation has no Organizations or Brands. `portal:import` creates them from a JSON file, and `brand:import` loads products and pages from a folder. Both check everything first and can be run again. Only `database/setup/demo.json` is in the repository; other files there are ignored by Git.

## Social publishing

Networks implement `SocialNetwork`: Facebook Page, Instagram professional account and Telegram. The owner adds accounts in the admin panel. A post goes to the accounts chosen for that item, else for its parent page, else for its section, else to the Brand's defaults.

A failed post is never repeated automatically, because the network may have published it before the error. The owner checks and presses "Post again". Facebook and Instagram download content from the site, so they need a public HTTPS address.

## Running it

| Need | Why |
|---|---|
| PHP 8.5 image with `imagick` and `exif` | image copies; Composer accepts PHP 8.4 or later |
| PostgreSQL | includes a check constraint on asset management |
| Shared cache and session store | one-time login values and central logout |
| More than one PHP worker | Brand sites call the issuer over HTTP during sign-in |
| Node process | server-side rendering; without it, pages still work in the browser and link previews still have their data |
| Queue worker (`queue` container) | emails and social posts; without it they wait |
| Scheduler (`scheduler` container) | checks online payments every 5 minutes, cancels unpaid orders every hour |

Do not run the application under Octane yet; see [authentication](authentication.md#limits-and-risks).

## Dependencies added

| Package | Why |
|---|---|
| `laravel/passport`, `mindtwo/laravel-identity` | OAuth server and its OIDC layer; see [authentication](authentication.md) |
| `facile-it/php-openid-client` | verifies sign-in responses on Brand domains |
| `laravel/fortify` | registration, passwords and email verification, without its own UI |
| `laravel/socialite`, `socialiteproviders/apple`, `socialiteproviders/microsoft` | external sign-in; Facebook and GitHub are built into Socialite |
| `inertiajs/inertia-laravel`, `@inertiajs/react`, `@inertiajs/vite`, `react`, `react-dom` | the frontend |
| `typescript`, `@vitejs/plugin-react`, `@types/*` (development) | type checks and builds |
| `symfony/html-sanitizer` | cleans text from the page editor, so an account cannot place scripts on a public site |
| `@tiptap/*` | the page editor; loaded only in the admin panel |
| `laravel/boost` (development) | Laravel guidance for AI-assisted work |

## Not built

A booking calendar, customer accounts in the shop, shipping rates by weight or country, tax, a Brand manager role, object storage, translations and production deployment.
