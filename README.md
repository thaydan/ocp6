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
4. Create database table with : "php bin/console doctrine:schema:update --dump-sql --force"
5. Optionally, load the demo data by running the command : "php bin/console doctrine:fixtures:load"
6. Then, launch the application by running the following command "symfony serve".
7. Go to the URL that is given, your website is now ready.

## Upgrade

1. Download the project files and replace old files, then open the project with your IDE.
2. Check the .env file, and fill the new fields if there are any.
3. Update your database with the command : "php bin/console doctrine:migrations:migrate"
