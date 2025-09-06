FROM php:8.3-cli

# Dependências do sistema
RUN apt-get update && apt-get install -y \
    unzip git curl libpng-dev libonig-dev libxml2-dev zip libzip-dev \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set workdir
WORKDIR /var/www/html

# Instalar dependências do Laravel (se ainda não tiver vendor/)
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

# Copiar código
COPY . .

# Gerar autoload
RUN composer dump-autoload
