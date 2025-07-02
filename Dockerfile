FROM php:8.0-cli

RUN apt-get update && apt-get install -y \
    unzip \
    git \
    zip \
    netcat \
    libzip-dev \
    && docker-php-ext-install zip sockets pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN git config --global --add safe.directory /app

WORKDIR /app

COPY docker-entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
