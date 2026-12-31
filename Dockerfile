FROM php:8.2-apache

RUN apt-get update && \
    apt-get install -y \
    git \
    zip \
    unzip \
    libpq-dev && \
    docker-php-ext-install pdo pdo_pgsql pgsql && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Configuration upload PHP
RUN printf "upload_max_filesize=5M\npost_max_size=8M\nmax_file_uploads=20\n" \
    > /usr/local/etc/php/conf.d/taskmanager-uploads.ini
    
WORKDIR /var/www/html

COPY . .

RUN composer install --no-dev --optimize-autoloader

# Configuration PHP Upload
RUN printf "upload_max_filesize=5M\npost_max_size=6M\nmax_file_uploads=10\n" \
    > /usr/local/etc/php/conf.d/uploads.ini

# Dossier de stockage hors du dossier public Apache
RUN mkdir -p /var/taskmanager-uploads && \
    chgrp -R 0 /var/taskmanager-uploads && \
    chmod -R g+rwX /var/taskmanager-uploads

# Permissions OpenShift
RUN chgrp -R 0 /var/www/html && \
    chmod -R g+rwX /var/www/html

RUN sed -i 's/80/8080/g' /etc/apache2/ports.conf && \
    sed -i 's/:80/:8080/g' /etc/apache2/sites-available/000-default.conf

EXPOSE 8080

CMD ["apache2-foreground"]