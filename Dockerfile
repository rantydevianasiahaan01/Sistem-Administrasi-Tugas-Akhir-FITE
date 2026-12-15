FROM php:8.4-cli

# System dependencies & PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        mbstring \
        intl \
        zip \
        bcmath \
        opcache \
        pcntl \
    && rm -rf /var/lib/apt/lists/*

# Node.js 22 for Vite asset builds
COPY --from=node:22-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

# Install Node dependencies
COPY package.json package-lock.json ./
RUN npm ci

# Dependensi migrasi skema (Sequelize) dipakai entrypoint saat kontainer mulai
COPY schema/package.json schema/package-lock.json ./schema/
RUN npm --prefix schema ci

# Copy application source
COPY . .

# Optimize autoloader & build frontend assets
RUN composer dump-autoload --optimize --no-scripts \
    && npm run build

# Entrypoint: siapkan folder storage, migrasi skema, lalu jalankan perintah
COPY docker/app-entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN chmod +x /usr/local/bin/app-entrypoint.sh

ENV APP_PORT=8001
EXPOSE 8001

ENTRYPOINT ["/usr/local/bin/app-entrypoint.sh"]
CMD ["sh", "-c", "php artisan serve --host=0.0.0.0 --port=${APP_PORT:-8001}"]
