FROM php:8.2-apache

# Dépendances système et PostgreSQL
RUN apt-get update && \
    apt-get install -y \
        git \
        zip \
        unzip \
        libpq-dev && \
    docker-php-ext-install pdo pdo_pgsql pgsql && \
    rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configuration PHP Upload
RUN printf "file_uploads=On\nupload_max_filesize=5M\npost_max_size=8M\nmax_file_uploads=20\n" \
    > /usr/local/etc/php/conf.d/taskmanager-uploads.ini

# Répertoire application
WORKDIR /var/www/html

COPY . .

# Dépendances PHP
RUN composer install --no-dev --optimize-autoloader

# Dossier persistant pour les pièces jointes
RUN mkdir -p /var/taskmanager-uploads && \
    chgrp -R 0 /var/taskmanager-uploads && \
    chmod -R g+rwX /var/taskmanager-uploads

# Permissions compatibles OpenShift
RUN chgrp -R 0 /var/www/html && \
    chmod -R g+rwX /var/www/html

# Apache sur le port 8080
RUN sed -i 's/80/8080/g' /etc/apache2/ports.conf && \
    sed -i 's/:80/:8080/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 8080

CMD ["apache2-foreground"]