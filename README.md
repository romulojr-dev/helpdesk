# Helpdesk

A helpdesk built with Laravel 13, Livewire 4, Alpine.js, Tailwind CSS and MySQL. Work in progress.

[![CI](https://github.com/romulojr-dev/helpdesk/actions/workflows/ci.yml/badge.svg)](https://github.com/romulojr-dev/helpdesk/actions/workflows/ci.yml)

## Local setup

Needs PHP 8.4, Composer, Node 24 and Docker.

```bash
docker compose up -d        # MySQL and Mailpit
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
composer run dev
```

The app runs at http://localhost:8000 and caught mail at http://localhost:8025.

## Checks

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
./vendor/bin/pest --coverage    # needs Xdebug (XDEBUG_MODE=coverage) or PCOV
```
