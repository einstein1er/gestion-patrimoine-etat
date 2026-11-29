FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev libzip-dev unzip git \
    && docker-php-ext-install -j2 pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

RUN php -r 'foreach (["pdo_pgsql", "zip", "dom", "mbstring", "xml", "xmlwriter"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "Extension manquante : ".$extension.PHP_EOL); exit(1); } }'

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
