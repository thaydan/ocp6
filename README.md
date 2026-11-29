# Snowboard Tricks

[![Codacy Badge](https://api.codacy.com/project/badge/Grade/7b19445fdaa44e54b863797ad411f556)](https://app.codacy.com/gh/thaydan/ocp6?utm_source=github.com&utm_medium=referral&utm_content=thaydan/ocp6&utm_campaign=Badge_Grade_Settings)

## Requirements

You need :
- an operating system with PHP 8.2 or more, Composer and Symfony
- a database to save app data

## Intallation

1. Download the project files and open the project with your IDE.
2. Config the .env file at the root of the project. Set the adresse of the database, the akismet key and the upload directory. Put a long random APP_SECRET (e.g. `openssl rand -hex 32`) in a `.env.local` file, never in `.env`.
3. Install the required libraries with the command : "composer install"
4. Create the database tables with : "php bin/console doctrine:migrations:migrate"
5. Optionally, load the demo data by running the command : "php bin/console doctrine:fixtures:load"
6. Then, launch the application by running the following command "symfony serve".
7. Go to the URL that is given, your website is now ready.

## Upgrade

1. Download the project files and replace old files, then open the project with your IDE.
2. Check the .env file, and fill the new fields if there are any.
3. Update your database with the command : "php bin/console doctrine:migrations:migrate"

## Tests

The functional tests run against a real MariaDB 11.8 (the `_test` suffix is added to the database name in the test environment):

```bash
export DATABASE_URL="mysql://user:password@127.0.0.1:3306/ocp6?serverVersion=11.8.2-MariaDB&charset=utf8mb4"
export MAILER_DSN=null://null MAILER_SENDER_EMAIL=noreply@example.test MAILER_SENDER_NAME=Test
composer test
```

`composer test` recreates the test database (migrations + demo fixtures) then runs PHPUnit.

## Deployment (Docker / Dokploy)

The `Dockerfile` builds a single container (nginx + php-fpm, supervised by supervisord) that listens on port 80.
At startup, `docker/entrypoint.sh` waits for the database, runs the migrations, installs the assets and warms the cache.

Environment variables to set on the server (never in the repository):

| Variable | Example |
|---|---|
| `APP_SECRET` | a long random string (`openssl rand -hex 32`) |
| `DATABASE_URL` | `mysql://user:password@host:3306/db?serverVersion=11.8.2-MariaDB&charset=utf8mb4` |
| `MAILER_DSN` | `smtp://...` (or `null://null` to disable mails) |
| `MAILER_SENDER_EMAIL`, `MAILER_SENDER_NAME` | sender of the password reset mails |
| `AKISMET_KEY` | optional: without it, comments are accepted without the anti-spam check |

Mount a volume on `/var/www/html/public/uploads` to keep the uploaded images (the demo images are copied into it if they are missing).
The site is expected behind Traefik and Cloudflare: the `X-Forwarded-*` headers of private-network proxies are trusted.

To load the demo data on a server, build the image with `--build-arg WITH_DEV=1` and run `APP_ENV=dev php bin/console doctrine:fixtures:load` inside the container.
