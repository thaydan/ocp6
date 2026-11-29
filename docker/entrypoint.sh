#!/bin/sh
# Démarrage du conteneur : préparation de l'application, puis nginx + php-fpm via supervisord.
set -eu

cd /var/www/html

# Forcé ici aussi : le dossier public/uploads est un volume, l'adresse publique est /uploads
export UPLOAD_DIRECTORY=/uploads
export APP_ENV="${APP_ENV:-prod}"

echo "[entrypoint] démarrage (APP_ENV=$APP_ENV)"

# Les images de démonstration manquantes sont recopiées dans le volume (sans rien écraser)
mkdir -p public/uploads/fixtures
if [ -d /opt/fixtures-uploads ]; then
    (cd /opt/fixtures-uploads && find . -type f) | while read -r f; do
        if [ ! -e "public/uploads/fixtures/$f" ]; then
            mkdir -p "public/uploads/fixtures/$(dirname "$f")"
            cp -p "/opt/fixtures-uploads/$f" "public/uploads/fixtures/$f"
        fi
    done
fi

# Attendre que la base réponde (jusqu'à 2 minutes), sans jamais démarrer sans elle
tries=0
until php bin/console dbal:run-sql 'SELECT 1' >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "[entrypoint] la base de données ne répond pas : arrêt" >&2
        php bin/console dbal:run-sql 'SELECT 1' >&2 || true
        exit 1
    fi
    sleep 2
done

echo "[entrypoint] migrations"
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "[entrypoint] assets et cache"
php bin/console assets:install public --no-interaction
php bin/console cache:clear --no-interaction

chown -R www-data:www-data var public/uploads

echo "[entrypoint] nginx + php-fpm"
exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
