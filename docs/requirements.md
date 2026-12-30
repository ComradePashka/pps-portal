# Requirements

**Done** means implemented and covered by automated tests or a manual check. **Later** means agreed but not started.

| Area | Requirement | State |
|---|---|---|
| Sites | Each Brand has its own domain, with no Brand subdomains | Done |
| Sites | One application chooses the Brand from the hostname | Done |
| Sites | CryptoArtHut stays a separate project | Agreed; may be connected later |
| Sites | Public pages have server rendering, metadata, sitemap and robots.txt | Done |
| Identity | One account across all sites, with credentials entered only on the portal | Done |
| Identity | OIDC from the first release, with the portal as issuer | Done |
| Identity | Sign out of one site, or everywhere | Done |
| Identity | Facebook, Apple, Microsoft and GitHub sign-in with safe linking | GitHub works with real credentials (checked by the founder). Facebook needs HTTPS. Apple and Microsoft not tried |
| Ownership | An Organization owns Brands and can have several owners | Model supports it; no screen to add owners |
| Collaboration | Contributors join by invitation and publish without approval | Done; email delivery not checked |
| Collaboration | Agreement version and acceptance date are recorded | Done |
| Collaboration | Administrative data is separate between Brands | Done |
| Collaboration | A separate Brand manager role | Later |
| Departure | Published work stays; the artist can still remove it from the Brand | Done |
| Departure | Removal does not affect other uses, and credits are kept | Done |
| Media | One original is reused across Brands without copying it | Done |
| Media | Virtual galleries, tags with Brand defaults, one search over name, description and tags | Done |
| Media | Thumbnails and a full-screen viewer | Done |
| Media | Search and link preview data for images and pages | Done; previews not checked on a real network |
| Media | Originals in external object storage | Later |
| Content | Pages and collections with an editor, gallery images and embeds | Done |
| Content | Logo, favicon, colours and custom CSS per Brand | Done |
| Content | Artists edit their profile, their images and pages assigned to them | Done |
| Jungle Fairies | Home, services, gallery and artist pages | Done; gallery is empty |
| Jungle Fairies | Text and images | Entered by the founder in the admin panel |
| Business | Services, optionally with a request form | Done |
| Business | Forms built in the admin panel; requests and contacts kept in our database | Done; email delivery not checked |
| Shop | Products with stock, cart and order steps up to delivery or refund, in USD | Done |
| Shop | Manual payment confirmed by the owner | Done |
| Shop | PayPal | Built; tested only against simulated responses |
| Social | Accounts per Brand, with exceptions per section and per item; queue and manual repeat | Done |
| Social | Facebook Page, Instagram and Telegram | Built; tested only against simulated responses |
| Business | Booking calendar, customer accounts | Later |
| Language | English first, ready for translation | English only; text is not extracted yet |

Organizations do not record tax, shareholding, licensing or compliance information.
