FROM php:8.3-apache

COPY index.php submit.php config.php /var/www/html/
COPY css/ /var/www/html/css/
COPY js/ /var/www/html/js/
COPY data/ /var/www/html/data/

EXPOSE 80