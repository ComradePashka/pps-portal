# Production images: "app" serves the sites and runs the background tasks, "ssr" renders Brand pages.
FROM dunglas/frankenphp:1-php8.5 AS php
RUN install-php-extensions @composer bcmath exif imagick intl opcache pcntl pdo_pgsql zip
WORKDIR /app

FROM php AS vendor
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative

FROM node:24-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts
COPY . .
COPY --from=vendor /app/vendor vendor
RUN npm run build && npm prune --omit=dev --ignore-scripts

FROM node:24-slim AS ssr
WORKDIR /app
ENV NODE_ENV=production
COPY --from=frontend /app/package.json ./
COPY --from=frontend /app/node_modules node_modules
COPY --from=frontend /app/bootstrap/ssr bootstrap/ssr
USER 1000:1000
LABEL app=pps-portal
CMD ["node", "bootstrap/ssr/app.js"]

FROM php AS app
ENV VIEW_COMPILED_PATH=/tmp/views XDG_CONFIG_HOME=/config XDG_DATA_HOME=/data
# Large photos use the disk beyond this, or one 24-megapixel photo would need 400 MB of memory.
ENV MAGICK_MEMORY_LIMIT=128MiB MAGICK_MAP_LIMIT=128MiB
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY deploy/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY deploy/Caddyfile /etc/caddy/Caddyfile
COPY --chmod=755 deploy/start /usr/local/bin/start
COPY --from=vendor /app /app
COPY --from=frontend /app/public/build public/build
# Inertia looks for this file before it asks the "ssr" container.
COPY --from=frontend /app/bootstrap/ssr bootstrap/ssr
RUN ln -s /app/storage/app/public public/storage \
    && mkdir -p /config /data && chown -R 1000:1000 /config /data bootstrap/cache storage
USER 1000:1000
LABEL app=pps-portal
ENTRYPOINT ["start"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
