# Pristine phpBB at a pinned version on PHP 8.3, for developing this extension. Core is never edited.
FROM php:8.3-apache

ARG PHPBB_VERSION=3.3.19
ARG PHPBB_SHA256=1530e5cabf7ecc9ecfaed3fa13da79f9e8a514623beafababc8800b5ce966de9

RUN apt-get update \
 && apt-get install -y --no-install-recommends unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j"$(nproc)" gd mysqli zip intl opcache \
 && rm -rf /var/lib/apt/lists/* \
 && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN curl -fsSL -o /tmp/phpbb.zip "https://download.phpbb.com/pub/release/${PHPBB_VERSION%.*}/${PHPBB_VERSION}/phpBB-${PHPBB_VERSION}.zip" \
 && echo "${PHPBB_SHA256}  /tmp/phpbb.zip" | sha256sum -c - \
 && unzip -q /tmp/phpbb.zip -d /tmp \
 && rm -rf /var/www/html && mv /tmp/phpBB3 /var/www/html \
 && rm /tmp/phpbb.zip \
 && chown -R www-data:www-data /var/www/html

COPY entrypoint.sh /usr/local/bin/board-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/board-entrypoint && chmod +x /usr/local/bin/board-entrypoint

ENTRYPOINT ["board-entrypoint"]
CMD ["apache2-foreground"]
