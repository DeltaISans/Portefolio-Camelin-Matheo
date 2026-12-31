FROM php:8.4-apache

# Dépendances système et extensions PHP pour PostgreSQL
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Configuration PHP sécurisée pour les uploads et sessions
RUN { \
      echo 'file_uploads = On'; \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 12M'; \
      echo 'max_execution_time = 30'; \
      echo 'expose_php = Off'; \
      echo 'session.use_strict_mode = 1'; \
      echo 'session.use_only_cookies = 1'; \
      echo 'session.cookie_httponly = 1'; \
    } > /usr/local/etc/php/conf.d/portfolio.ini

# VirtualHost Apache durci
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . /var/www/html

# Assurer la lecture des fichiers statiques par Apache (www-data) et préparer les dossiers d'upload
RUN chmod -R a+rX /var/www/html \
    && mkdir -p /var/www/html/uploads/projects /var/www/html/uploads/cv /var/www/html/uploads/profile \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod 755 /var/www/html/uploads /var/www/html/uploads/projects /var/www/html/uploads/cv /var/www/html/uploads/profile

EXPOSE 80
