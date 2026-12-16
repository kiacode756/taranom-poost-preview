FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN printf '%s\n' \
    'upload_max_filesize=6M' \
    'post_max_size=8M' \
    'max_execution_time=60' \
    'date.timezone=Asia/Tehran' \
    > /usr/local/etc/php/conf.d/taranom.ini

WORKDIR /var/www/html
COPY . /var/www/html/
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/railway-entrypoint.sh /usr/local/bin/railway-entrypoint
RUN chmod +x /usr/local/bin/railway-entrypoint \
    && php -m | grep -qi '^fileinfo$'

EXPOSE 8080
CMD ["/usr/local/bin/railway-entrypoint"]
