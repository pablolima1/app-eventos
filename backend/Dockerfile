# syntax=docker/dockerfile:1
# Imagem de produção do backend. Construída pelo workflow .github/workflows/deploy.yml.

FROM serversideup/php:8.4-fpm-nginx-alpine AS base
USER root
# pdo_mysql, opcache, pcntl, zip e redis já vêm na imagem. gd e exif: processamento de imagens enviadas.
RUN install-php-extensions intl bcmath gd exif
USER www-data

# ---- build: dependências PHP e assets do Vite ----
FROM base AS build
USER root
RUN apk add --no-cache nodejs npm
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .
# O Vite roda com o PHP disponível (plugins como o Wayfinder chamam o artisan durante o build).
RUN composer dump-autoload --optimize --no-dev \
 && npm run build \
 && rm -rf node_modules tests \
 && rm -f bootstrap/cache/*.php

# ---- final: só o necessário para rodar ----
FROM base
COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html
