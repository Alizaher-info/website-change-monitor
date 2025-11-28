FROM php:8.2-fpm

# System Dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    && docker-php-ext-install \
    pdo \
    pdo_mysql \
    zip \
    intl

# Composer installieren
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Symfony CLI installieren (optional, für Entwicklung nützlich)
RUN curl -sS https://get.symfony.com/cli/installer | bash && \
    mv /root/.symfony*/bin/symfony /usr/local/bin/symfony

WORKDIR /var/www/backend

# Composer Dependencies installieren
COPY composer.json ./
RUN composer install --no-scripts --no-autoloader --prefer-dist

# Restliche Dateien kopieren
COPY . .

# Autoloader optimieren
RUN composer dump-autoload --optimize

# Berechtigungen setzen mit korrekten Rechten für SQLite
RUN mkdir -p /var/www/backend/var && \
    chown -R www-data:www-data /var/www/backend/var && \
    chmod -R 775 /var/www/backend/var

EXPOSE 9000

CMD ["php-fpm"]
