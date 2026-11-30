# syntax=docker/dockerfile:1

# One container runs the web server, the queue worker and the scheduler,
# because the free hosting plan offers a single service.

FROM php:8.4-apache-bookworm AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends supervisor \
    && docker-php-ext-install -j"$(nproc)" bcmath opcache pcntl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html

FROM base AS vendor
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize

# The stylesheet imports Flux from vendor, so assets build on top of the PHP install.
FROM node:24-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=vendor /var/www/html ./
RUN npm run build

FROM base AS app
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite
COPY docker/app/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/app/ports.conf /etc/apache2/ports.conf
COPY docker/app/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/app/supervisord.conf /etc/supervisor/helpdesk.conf
COPY --chmod=0755 docker/app/entrypoint.sh /usr/local/bin/entrypoint
COPY --from=vendor /var/www/html ./
COPY --from=assets /app/public/build ./public/build
ENV PORT=10000 DB_CONNECTION=mysql LOG_CHANNEL=stderr
EXPOSE 10000
ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisor/helpdesk.conf"]
