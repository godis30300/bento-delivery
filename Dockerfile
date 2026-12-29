FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libsqlite3-dev \
    && docker-php-ext-install pdo_pgsql \
    && (php -m | grep -q pdo_sqlite || docker-php-ext-install pdo_sqlite) \
    && sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY db.php migrate.php menu.php ./
COPY public/ public/
COPY tests/ tests/
RUN find . -name '*.php' -print0 | xargs -0 -n 1 php -l \
    && sh tests/run.sh && rm -rf tests var /tmp/bite-smoke.log
EXPOSE 80
CMD ["sh", "-ec", "for attempt in $(seq 1 30); do if php migrate.php; then exec apache2-foreground; fi; sleep 2; done; exit 1"]
