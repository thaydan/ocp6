# Image unique (nginx + php-fpm, gérés par supervisord) pour Dokploy. Port 80.
#
#   docker build -t ocp6 .                      image de production (sans paquets de développement)
#   docker build --build-arg WITH_DEV=1 -t ocp6-dev .   avec PHPUnit et les fixtures (pour la CI)
#
# Rien de secret ici : APP_SECRET, DATABASE_URL, MAILER_DSN, MAILER_SENDER_EMAIL,
# MAILER_SENDER_NAME et AKISMET_KEY sont fournis à l'exécution par les variables d'environnement.
FROM php:8.4.29-fpm-bookworm

ARG WITH_DEV=0

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    UPLOAD_DIRECTORY=/uploads

# Serveur web, superviseur et extensions PHP (pdo_mysql pour MariaDB, intl, zip, gd, opcache)
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        nginx supervisor unzip git \
        libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd opcache \
    && php -m | grep -ix pdo_mysql \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

# Dépendances d'abord (couche mise en cache tant que composer.lock ne change pas).
# --no-scripts : aucun bin/console au build, le démarrage s'en charge.
COPY composer.json composer.lock symfony.lock ./
RUN if [ "$WITH_DEV" = "1" ]; then composer install --no-scripts; \
    else composer install --no-dev --no-scripts; fi \
    && test -f vendor/autoload_runtime.php

COPY . .
RUN if [ "$WITH_DEV" = "1" ]; then composer dump-autoload; else composer dump-autoload --no-dev --classmap-authoritative; fi \
    && test -f vendor/autoload_runtime.php

# Les images de démonstration sont gardées hors du dossier des envois, qui est un volume :
# l'entrée de démarrage les recopie dans le volume si elles y manquent.
RUN mkdir -p public/uploads var \
    && if [ -d public/uploads/fixtures ]; then mv public/uploads/fixtures /opt/fixtures-uploads; fi \
    && chown -R www-data:www-data var public/uploads

# Les envois des utilisateurs : à monter en volume
VOLUME ["/var/www/html/public/uploads"]

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
