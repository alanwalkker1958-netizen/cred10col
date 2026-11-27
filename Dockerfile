# Imagen oficial de PHP con Apache
FROM php:8.2-apache

# Habilitar mod_rewrite y extensiones necesarias
RUN a2enmod rewrite \
    && docker-php-ext-install opcache

# Copiar todos los archivos del proyecto al directorio web de Apache
COPY . /var/www/html/

# Ajustar permisos para Apache (escritura en carpetas de transacciones y estados)
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 777 /var/www/html/actions /var/www/html/data /var/www/html/datac /var/www/html/token_bank 2>/dev/null || true \
    && chmod 666 /var/www/html/transacciones_pse.json /var/www/html/admin/config.json 2>/dev/null || true

# Puerto del contenedor
EXPOSE 80
