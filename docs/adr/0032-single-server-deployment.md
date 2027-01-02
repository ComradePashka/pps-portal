# 0032: One server with Docker Compose and FrankenPHP

**Status:** Proposed. **Type:** Decision. Carries out [0020, VPS for initial hosting](README.md).

**Context.** The sites need a cheap first home that one person can run, on any provider. Brands have their own domains, and new ones should not need work on the server.

**Decision.** GitHub Actions tests each push to `main`, builds the images and, once enabled, updates the server over SSH. One server runs the containers in `compose.production.yaml`. FrankenPHP is the web server, gets the HTTPS certificates and runs PHP. It requests a certificate on the first visit, after asking the portal whether the domain belongs to a Brand. Files and the database stay on the server's disk, with daily copies and a script to fetch them.

**Considered.** Building on the server needs no registry, but compiling the PHP extensions takes too long and too much memory on a small one. Nginx with PHP-FPM and Certbot needs more parts and a manual step for each domain. Managed platforms would need object storage first and tie us to a provider. FrankenPHP's worker mode is faster but keeps the application in memory like Octane, which we do not support yet.

**Consequences.** An update takes the sites offline for a few seconds, and a failed server means restoring from a copy. GitHub holds a key that controls the server, so access to the repository must stay limited. The Dockerfile works anywhere, so GitHub can be replaced.
