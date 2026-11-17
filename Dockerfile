# syntax=docker/dockerfile:1
# Billing reference repository. PHP 8.5, Symfony 7.4.
FROM php:8.5-cli AS base
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app

FROM base AS build
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative

FROM php:8.5-cli AS runtime
WORKDIR /app
COPY --from=build /app /app
# The release is the commit SHA of the build. It reaches the error monitor as `release`.
ARG COMMIT_SHA=unknown
ENV APP_ENV=prod APP_DEBUG=0 SENTRY_RELEASE=${COMMIT_SHA}
RUN mkdir -p var/data && chown -R www-data:www-data var
USER www-data
EXPOSE 8000
ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
