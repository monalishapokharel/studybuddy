# StudyBuddy container for Google Cloud Run (or any Docker host)
FROM php:8.2-apache

# PHP extensions the app uses
RUN docker-php-ext-install mysqli \
 && a2enmod rewrite headers \
 && { \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 12M'; \
      echo 'expose_php = Off'; \
      echo 'session.cookie_httponly = 1'; \
      echo 'session.cookie_samesite = Lax'; \
    } > /usr/local/etc/php/conf.d/studybuddy.ini \
 # Allow .htaccess files (the uploads folder uses one)
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Cloud Run tells the container which port to listen on (default 8080)
ENV PORT=8080
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/

# Settings come from environment variables on Cloud Run
RUN if [ ! -f /var/www/html/config.php ]; then cp /var/www/html/config.example.php /var/www/html/config.php; fi \
 && mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 8080
