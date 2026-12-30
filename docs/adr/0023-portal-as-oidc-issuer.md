# 0023: The portal is the OIDC issuer from the first release

**Status:** Accepted. The library choice awaits founder review. **Type:** Decision.

**Context.** Brands have unrelated domains, so they cannot share a cookie. People should still have one account.

**Decision.** The portal is an OpenID Connect issuer and each Brand domain is a client. Passport with `mindtwo/laravel-identity` provides the issuer, and `facile-it/php-openid-client` verifies sign-in on Brand domains.

**Alternatives.** A custom signed handoff would be security-critical code of our own. A hosted identity provider would put accounts outside our control. Separate accounts per Brand would break the single identity.

**Consequences.** A Brand can move to its own application and keep the same sign-in, but it will then need standard logout notifications. The issuer package is young and must be reviewed at each upgrade. Details are in [authentication](../authentication.md).
