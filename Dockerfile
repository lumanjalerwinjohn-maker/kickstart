FROM php:8.2-apache

# Install PostgreSQL & MySQL PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql mysqli \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite, allow .htaccess overrides, and expose container env vars to PHP
RUN a2enmod rewrite headers \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf "variables_order = \"EGPCS\"\nexpose_php = Off\nupload_max_filesize = 40M\npost_max_size = 45M\nmax_file_uploads = 5\n" > /usr/local/etc/php/conf.d/env.ini

# Copy application files
WORKDIR /var/www/html
COPY . /var/www/html

# Ensure uploads directory exists and is writable by Apache
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

# Support dynamic $PORT (Koyeb/Cloud) defaulting to 80
EXPOSE 8080
CMD ["sh", "-c", "PORT=${PORT:-8080}; if [ -n \"${KICKSTART_ACTIVITY_PROOFS_DIR:-}\" ]; then PROOFS_DIR=\"$KICKSTART_ACTIVITY_PROOFS_DIR\"; elif [ -n \"${RAILWAY_VOLUME_MOUNT_PATH:-}\" ]; then PROOFS_DIR=\"${RAILWAY_VOLUME_MOUNT_PATH%/}/activity_proofs\"; else PROOFS_DIR=\"/var/www/html/uploads/activity_proofs\"; fi; mkdir -p \"$PROOFS_DIR\"; chown www-data:www-data \"$PROOFS_DIR\"; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
