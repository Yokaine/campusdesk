FROM php:8.3-cli-alpine

RUN apk add --no-cache git unzip icu-dev \
    && docker-php-ext-install intl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json ./
RUN composer install --no-interaction --no-scripts --prefer-dist || true

COPY . .
RUN composer install --no-interaction --no-scripts --prefer-dist

ENV APP_ENV=dev
EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]